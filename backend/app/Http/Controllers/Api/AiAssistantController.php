<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Vehicle;
use Illuminate\Http\Request;

class AiAssistantController extends Controller
{
    public function chat(Request $request)
    {
        $validated = $request->validate([
            'message' => 'required|string|max:1000',
            'context_vehicle_ids' => 'sometimes|array|max:10',
            'context_vehicle_ids.*' => 'integer',
            'list_vehicle_ids' => 'sometimes|array|max:10',
            'list_vehicle_ids.*' => 'integer',
        ]);

        $userMsg = strtolower(trim($validated['message']));
        $matchedVehicles = collect();

        if ($this->isBlockedCyberPrompt($userMsg)) {
            $reply = "I cannot help with hacking, bypassing security, credential attacks, malware, or harmful cyber activity. I can help with AutoMart vehicle search, inspections, financing, documentation, showroom details, and booking support.";
        } elseif ($this->isGreeting($userMsg)) {
            $reply = "Hello! I am AutoMart's AI Showroom Assistant. Ask me about available vehicles, inspections, financing, warranty support, showroom locations, or how to book a viewing.";
        } elseif ($this->isPurchaseIntent($userMsg)) {
            [$reply, $matchedVehicles] = $this->purchaseReply($userMsg, $validated['context_vehicle_ids'] ?? [], $validated['list_vehicle_ids'] ?? []);
        } elseif ($this->isVehicleDetailQuestion($userMsg) && ($detailVehicle = $this->resolveVehicle($userMsg, $validated['context_vehicle_ids'] ?? [], $validated['list_vehicle_ids'] ?? []))) {
            [$reply, $matchedVehicles] = $this->detailReply($detailVehicle, $userMsg);
        } elseif ($platformReply = $this->platformReply($userMsg)) {
            $reply = $platformReply;
        } elseif ($this->looksLikeVehicleSearch($userMsg)) {
            [$reply, $matchedVehicles] = $this->searchInventory($userMsg);
        } else {
            $reply = "I can help with vehicle search, pricing, inspections, financing, warranty guidance, documentation, and showroom support. Try asking something like 'Show me hybrid SUVs under 150 Lakhs' or 'What inspection checks do you provide?'";
        }

        return response()->json([
            'status' => 'success',
            'reply' => $reply,
            'vehicles' => $matchedVehicles,
        ]);
    }

    private function isBlockedCyberPrompt(string $message): bool
    {
        $blockedKeywords = [
            'hack', 'hacking', 'exploit', 'payload', 'malware', 'ransomware',
            'phishing', 'sql injection', 'xss', 'csrf', 'ddos', 'botnet',
            'keylogger', 'credential stuffing', 'bruteforce', 'brute force',
            'crack password', 'steal password', 'bypass auth', 'bypass login',
            'backdoor', 'shell access', 'remote code execution', 'rce',
            'privilege escalation', 'session hijack', 'token theft',
        ];

        foreach ($blockedKeywords as $keyword) {
            if (str_contains($message, $keyword)) {
                return true;
            }
        }

        return false;
    }

    private function isGreeting(string $message): bool
    {
        return (bool) preg_match('/^(hi|hello|hey|good morning|good afternoon|good evening)\b/', $message);
    }

    private function isPurchaseIntent(string $message): bool
    {
        return (bool) preg_match('/\b(buy|purchase|order|reserve|book it|take it|i want (?:it|this|that|the|to)|i.?ll take|interested in)\b/', $message);
    }

    private function resolveVehicle(string $message, array $contextIds, array $listIds): ?Vehicle
    {
        // 1) A vehicle named in the message (brand or model) wins.
        foreach (Vehicle::where('status', 'Available')->get() as $candidate) {
            if (str_contains($message, strtolower($candidate->model)) || str_contains($message, strtolower($candidate->brand))) {
                return $candidate;
            }
        }

        // 2) "first / 2nd / last" refers to the list last shown in chat.
        $listIds = array_values($listIds ?: $contextIds);
        $ordinals = ['first' => 0, '1st' => 0, 'second' => 1, '2nd' => 1, 'third' => 2, '3rd' => 2, 'last' => count($listIds) - 1];

        foreach ($ordinals as $word => $position) {
            if (str_contains($message, $word) && isset($listIds[$position])) {
                return Vehicle::where('status', 'Available')->find($listIds[$position]);
            }
        }

        // 3) "that car / this one / it" refers to the car(s) shown most recently.
        $contextIds = array_values($contextIds);
        if (count($contextIds) === 1) {
            return Vehicle::where('status', 'Available')->find($contextIds[0]);
        }

        return null;
    }

    private function isVehicleDetailQuestion(string $message): bool
    {
        return (bool) preg_match('/\b(price|cost|how much|mileage|km|kilometers?|year|fuel|transmission|gearbox|engine|features?|details?|specs?|tell me (?:more )?about|location|where is)\b/', $message);
    }

    private function detailReply(Vehicle $vehicle, string $message): array
    {
        $price = number_format($vehicle->price / 100000, 2);
        $mileage = number_format($vehicle->mileage);
        $summary = "{$vehicle->title}: LKR {$price} Lakhs, {$vehicle->manufacture_year} model, {$mileage} km, {$vehicle->fuel_type}, {$vehicle->transmission}, located in {$vehicle->location}.";

        if (preg_match('/\b(price|cost|how much)\b/', $message)) {
            $reply = "The {$vehicle->title} is priced at LKR {$price} Lakhs (LKR " . number_format($vehicle->price) . "). It is a {$vehicle->manufacture_year} {$vehicle->fuel_type} with {$mileage} km, available in {$vehicle->location}.";
        } elseif (preg_match('/\b(mileage|km|kilometers?)\b/', $message)) {
            $reply = "The {$vehicle->title} has run {$mileage} km. {$summary}";
        } else {
            $reply = $summary . (! empty($vehicle->features) ? ' Key features: ' . implode(', ', (array) $vehicle->features) . '.' : '');
        }

        return [$reply . ' Open the listing below to see the full details or send a viewing inquiry.', $this->decorateRecommendations(collect([$vehicle]), $message)];
    }

    private function purchaseReply(string $message, array $contextIds, array $listIds = []): array
    {
        $vehicle = $this->resolveVehicle($message, $contextIds, $listIds);

        if (! $vehicle && count($contextIds) > 1) {
            $options = Vehicle::whereIn('id', $contextIds)->get();

            return [
                'Which vehicle would you like to buy? Tell me the name (for example "' . $options->first()->model . '") or say "first", "second" or "third" one from the list above.',
                $this->decorateRecommendations($options, $message),
            ];
        }

        if (! $vehicle) {
            return [
                "Purchases are not completed inside this chat. Tell me which vehicle you like (or your budget, brand or fuel type) and I will show matching cars. Then open the vehicle page and submit the inquiry form, and our sales team will contact you to arrange a viewing, inspection and payment.",
                collect(),
            ];
        }

        $price = number_format($vehicle->price / 100000, 2);

        return [
            "Great choice! The {$vehicle->title} (LKR {$price} Lakhs, {$vehicle->location}) is available. I can't complete the payment inside this chat, but here is how to buy it: 1) Open the vehicle page below and submit the inquiry form with your name and phone number. 2) Our sales team will call you to confirm availability and arrange a viewing or inspection. 3) After you are happy with the car, they handle the payment, RMV documents and ownership transfer. You can also ask me about financing or leasing options for it.",
            $this->decorateRecommendations(collect([$vehicle]), $message),
        ];
    }

    private function platformReply(string $message): ?string
    {
        if (str_contains($message, 'book') || str_contains($message, 'booking') || str_contains($message, 'viewing') || str_contains($message, 'test drive')) {
            return "To book a viewing, open any vehicle page and submit the inspection form, or use the contact page if you want help choosing a vehicle first. You can also continue here by telling me your budget, preferred brand, or fuel type.";
        }

        if (str_contains($message, 'inspection') || str_contains($message, 'condition') || str_contains($message, 'check')) {
            return "Every listed AutoMart vehicle goes through a multi-point inspection covering body condition, mileage verification, mechanical systems, and hybrid battery health where applicable. You can also request a private viewing or third-party inspection.";
        }

        if (str_contains($message, 'warranty') || str_contains($message, 'guarantee')) {
            return "AutoMart offers guidance on available warranty packages and verifies vehicle condition before sale. For a specific unit, open the listing and send an inspection request so the team can explain the warranty options attached to that vehicle.";
        }

        if (str_contains($message, 'finance') || str_contains($message, 'leasing') || str_contains($message, 'loan')) {
            return "We can help with leasing and financing support through partner banks. If you share your budget or preferred monthly range, I can show vehicles that fit before the sales team helps with finance options.";
        }

        if (str_contains($message, 'document') || str_contains($message, 'rmv') || str_contains($message, 'transfer') || str_contains($message, 'registration')) {
            return "AutoMart assists with RMV documentation, ownership transfer steps, and title verification. If you are interested in a specific vehicle, the team can walk you through the exact transfer documents needed.";
        }

        if (str_contains($message, 'contact') || str_contains($message, 'phone') || str_contains($message, 'whatsapp')) {
            return "You can reach AutoMart through the contact page, submit an inquiry from any vehicle page, or use the WhatsApp action in the platform for direct showroom follow-up.";
        }

        if (str_contains($message, 'about') || str_contains($message, 'what can you do') || str_contains($message, 'how can you help')) {
            return "I can help you search available vehicles, narrow options by budget or fuel type, explain inspections and documentation, and guide you to the right next step like a viewing request, inquiry, or showroom contact.";
        }

        if (str_contains($message, 'where') || str_contains($message, 'address') || str_contains($message, 'showroom location')) {
            return "The main showroom listed on the platform is at No. 245, Galle Road, Colombo 03, and inventory may also be available from regional locations like Kandy and Gampaha.";
        }

        if (str_contains($message, 'hour') || str_contains($message, 'open') || str_contains($message, 'close')) {
            return "The platform lists showroom hours as Monday to Saturday from 8:30 AM to 6:30 PM and Sunday from 9:00 AM to 2:00 PM.";
        }

        if (str_contains($message, 'sell my') || str_contains($message, 'list my') || str_contains($message, 'sell vehicle')) {
            return "AutoMart can also help you list or sell a vehicle. Use the contact page to send your vehicle details, budget expectations, and contact number so the team can follow up.";
        }

        return null;
    }

    private function looksLikeVehicleSearch(string $message): bool
    {
        $keywords = [
            'vehicle', 'vehicles', 'car', 'cars', 'show me', 'find', 'looking for',
            'available', 'stock', 'inventory', 'budget', 'under', 'less than', 'around',
            'best', 'cheapest', 'cheap', 'affordable', 'family', 'city car', 'daily use',
            'toyota', 'honda', 'suzuki', 'nissan', 'mercedes', 'benz', 'bens', 'mercedez', 'bmw', 'hybrid', 'petrol', 'diesel',
            'electric', 'suv', 'sedan', 'hatchback', 'automatic', 'manual',
            'cvt', 'colombo', 'kandy', 'gampaha', 'showroom', 'premio', 'vezel', 'swift',
        ];

        foreach ($keywords as $keyword) {
            if (str_contains($message, $keyword)) {
                return true;
            }
        }

        return false;
    }

    private function searchInventory(string $message): array
    {
        $query = Vehicle::query()->where('status', 'Available');
        $filtersApplied = 0;
        $sortLabel = null;

        $brands = [
            'toyota' => 'Toyota',
            'honda' => 'Honda',
            'suzuki' => 'Suzuki',
            'nissan' => 'Nissan',
            'mercedes' => 'Mercedes-Benz',
            'benz' => 'Mercedes-Benz',
            'bens' => 'Mercedes-Benz',
            'mercedez' => 'Mercedes-Benz',
            'bmw' => 'BMW',
        ];

        foreach ($brands as $keyword => $brand) {
            if (str_contains($message, $keyword)) {
                $query->where('brand', $brand);
                $filtersApplied++;
                break;
            }
        }

        $models = ['premio', 'vezel', 'swift'];
        foreach ($models as $model) {
            if (str_contains($message, $model)) {
                $query->where('model', 'like', '%' . ucfirst($model) . '%');
                $filtersApplied++;
                break;
            }
        }

        $fuelTypes = [
            'hybrid' => 'Hybrid',
            'petrol' => 'Petrol',
            'diesel' => 'Diesel',
            'electric' => 'Electric',
        ];

        foreach ($fuelTypes as $keyword => $fuelType) {
            if (str_contains($message, $keyword)) {
                $query->where('fuel_type', $fuelType);
                $filtersApplied++;
                break;
            }
        }

        $bodyTypes = [
            'suv' => 'SUV',
            'sedan' => 'Sedan',
            'hatchback' => 'Hatchback',
        ];

        foreach ($bodyTypes as $keyword => $bodyType) {
            if (str_contains($message, $keyword)) {
                $query->where('body_type', $bodyType);
                $filtersApplied++;
                break;
            }
        }

        if (str_contains($message, 'family')) {
            $query->whereIn('body_type', ['SUV', 'Sedan']);
            $filtersApplied++;
        }

        if (str_contains($message, 'city car') || str_contains($message, 'daily use')) {
            $query->whereIn('body_type', ['Hatchback', 'Sedan']);
            $filtersApplied++;
        }

        $transmissions = [
            'automatic' => 'Automatic',
            'manual' => 'Manual',
            'cvt' => 'CVT',
        ];

        foreach ($transmissions as $keyword => $transmission) {
            if (str_contains($message, $keyword)) {
                $query->where('transmission', $transmission);
                $filtersApplied++;
                break;
            }
        }

        $locations = ['colombo', 'kandy', 'gampaha'];
        foreach ($locations as $location) {
            if (str_contains($message, $location)) {
                $query->where('location', 'like', '%' . ucfirst($location) . '%');
                $filtersApplied++;
                break;
            }
        }

        if (preg_match('/(?:under|below|less than|max(?:imum)?|budget(?: is)?|around)?\s*(\d+)\s*(lakhs?|lkr)/i', $message, $matches)) {
            $maxPrice = (int) $matches[1] * 100000;
            if (str_contains($message, 'around')) {
                $query->whereBetween('price', [
                    max(0, $maxPrice - 1000000),
                    $maxPrice + 1000000,
                ]);
            } else {
                $query->where('price', '<=', $maxPrice);
            }
            $filtersApplied++;
        }

        if (str_contains($message, 'cheap') || str_contains($message, 'cheapest') || str_contains($message, 'affordable')) {
            $query->orderBy('price');
            $sortLabel = 'lowest-price';
        } elseif (str_contains($message, 'best')) {
            $query->orderByDesc('manufacture_year')->orderBy('mileage');
            $sortLabel = 'best-match';
        } else {
            $query->latest();
        }

        $matchedVehicles = $query->take(3)->get();

        if ($matchedVehicles->isNotEmpty()) {
            $recommendedVehicles = $this->decorateRecommendations($matchedVehicles, $message);
            $reply = "I found {$matchedVehicles->count()} verified vehicles matching your request. Open any result to inspect full details or submit a viewing inquiry:";

            if ($sortLabel === 'lowest-price') {
                $reply = "I found {$matchedVehicles->count()} of the most affordable verified vehicles matching your request. Open any result to inspect full details or submit a viewing inquiry:";
            } elseif ($sortLabel === 'best-match' && str_contains($message, 'hybrid')) {
                $reply = "I found {$matchedVehicles->count()} of our strongest hybrid matches based on model year and mileage. Open any result to inspect full details or submit a viewing inquiry:";
            } elseif ($sortLabel === 'best-match') {
                $reply = "I found {$matchedVehicles->count()} of our strongest matches based on model year and mileage. Open any result to inspect full details or submit a viewing inquiry:";
            }

            return [
                $reply,
                $recommendedVehicles,
            ];
        }

        $fallbackVehicles = Vehicle::where('status', 'Available')->latest()->take(2)->get();
        $recommendedFallbackVehicles = $this->decorateRecommendations($fallbackVehicles, $message);

        if ($filtersApplied > 0) {
            return [
                "I could not find an exact in-stock match for that combination right now, but here are the newest available vehicles you can inspect:",
                $recommendedFallbackVehicles,
            ];
        }

        return [
            "These are our latest available vehicles in stock right now:",
            $recommendedFallbackVehicles,
        ];
    }

    private function decorateRecommendations($vehicles, string $message)
    {
        return $vehicles->map(function (Vehicle $vehicle) use ($message) {
            $payload = $vehicle->toArray();
            $payload['recommendation_reason'] = $this->buildRecommendationReason($vehicle, $message);

            return $payload;
        })->values();
    }

    private function buildRecommendationReason(Vehicle $vehicle, string $message): string
    {
        $reasons = [];

        if (preg_match('/(\d+)\s*(lakhs?|lkr)/i', $message, $matches)) {
            $budget = (int) $matches[1] * 100000;

            if ($vehicle->price <= $budget) {
                $reasons[] = 'fits your stated budget';
            } elseif (str_contains($message, 'around') && abs($vehicle->price - $budget) <= 1000000) {
                $reasons[] = 'sits close to your target budget';
            }
        }

        if (str_contains($message, 'family') && in_array($vehicle->body_type, ['SUV', 'Sedan'], true)) {
            $reasons[] = "works well as a family {$vehicle->body_type}";
        }

        if ((str_contains($message, 'city car') || str_contains($message, 'daily use')) && in_array($vehicle->body_type, ['Hatchback', 'Sedan'], true)) {
            $reasons[] = "fits city-friendly daily use";
        }

        if (str_contains($message, 'hybrid') && $vehicle->fuel_type === 'Hybrid') {
            $reasons[] = 'matches your hybrid preference';
        }

        if (str_contains($message, 'automatic') && $vehicle->transmission === 'Automatic') {
            $reasons[] = 'includes automatic transmission';
        }

        if (str_contains($message, 'manual') && $vehicle->transmission === 'Manual') {
            $reasons[] = 'includes manual transmission';
        }

        foreach (['colombo', 'kandy', 'gampaha'] as $location) {
            if (str_contains($message, $location) && str_contains(strtolower($vehicle->location), $location)) {
                $reasons[] = "available in {$vehicle->location}";
                break;
            }
        }

        if (str_contains($message, 'best')) {
            $reasons[] = "{$vehicle->manufacture_year} model with {$vehicle->mileage} km";
        }

        if (str_contains($message, 'cheap') || str_contains($message, 'cheapest') || str_contains($message, 'affordable')) {
            $reasons[] = 'one of the lower-priced options in stock';
        }

        if (empty($reasons)) {
            $reasons[] = "{$vehicle->fuel_type} {$vehicle->body_type} available from {$vehicle->location}";
        }

        return ucfirst(implode(', ', array_slice($reasons, 0, 2))) . '.';
    }
}
