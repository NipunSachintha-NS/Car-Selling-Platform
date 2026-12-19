<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Vehicle;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * The showroom chat assistant. It is rule based, not a language model: a message is matched
 * against whole words and phrases, in a fixed order, and only cars for sale are ever offered.
 */
class ShowroomAssistant
{
    private const MAX_RESULTS = 3;

    /** How many earlier search messages a follow-up such as "only Toyota" can build on. */
    private const MAX_SEARCH_STEPS = 4;

    /** Stands in the search context for each "show me more", so the next one shows the next cars. */
    private const MORE_MARKER = 'show more';

    /** Where each brand comes from, for "a German car" or "Japanese cars". */
    private const BRAND_ORIGINS = [
        'German' => ['BMW', 'Mercedes-Benz', 'Mercedes', 'Audi', 'Volkswagen', 'Porsche', 'Opel'],
        'Japanese' => ['Toyota', 'Honda', 'Nissan', 'Suzuki', 'Mitsubishi', 'Mazda', 'Subaru', 'Daihatsu', 'Lexus', 'Isuzu', 'Micro'],
        'Korean' => ['Hyundai', 'Kia', 'SsangYong'],
        'Indian' => ['Tata', 'Mahindra', 'Maruti', 'Bajaj'],
        'British' => ['Land Rover', 'Range Rover', 'Jaguar', 'Mini', 'Bentley', 'Rolls-Royce'],
        'European' => ['BMW', 'Mercedes-Benz', 'Mercedes', 'Audi', 'Volkswagen', 'Porsche', 'Opel', 'Land Rover', 'Range Rover', 'Jaguar', 'Mini', 'Volvo', 'Peugeot', 'Renault', 'Fiat'],
        'American' => ['Ford', 'Jeep', 'Chevrolet', 'Tesla', 'Cadillac'],
        'Chinese' => ['BYD', 'MG', 'Chery', 'DFSK', 'Geely'],
    ];

    private const ORIGIN_WORDS = [
        'german' => 'German', 'germany' => 'German', 'japanese' => 'Japanese', 'japan' => 'Japanese', 'jdm' => 'Japanese',
        'korean' => 'Korean', 'korea' => 'Korean', 'indian' => 'Indian', 'british' => 'British', 'european' => 'European', 'europe' => 'European',
        'american' => 'American', 'chinese' => 'Chinese', 'china' => 'Chinese',
    ];

    /** What customers type => the brand as stored. Brands in stock are added at run time. */
    private const BRANDS = [
        'toyota' => 'Toyota', 'honda' => 'Honda', 'suzuki' => 'Suzuki', 'nissan' => 'Nissan',
        'mitsubishi' => 'Mitsubishi', 'mazda' => 'Mazda', 'hyundai' => 'Hyundai', 'kia' => 'Kia',
        'bmw' => 'BMW', 'audi' => 'Audi', 'lexus' => 'Lexus', 'subaru' => 'Subaru', 'ford' => 'Ford',
        'mercedes' => 'Mercedes-Benz', 'mercedes-benz' => 'Mercedes-Benz', 'mercedes benz' => 'Mercedes-Benz',
        'mercedez' => 'Mercedes-Benz', 'merc' => 'Mercedes-Benz', 'benz' => 'Mercedes-Benz', 'bens' => 'Mercedes-Benz',
        'volkswagen' => 'Volkswagen', 'vw' => 'Volkswagen', 'land rover' => 'Land Rover', 'range rover' => 'Land Rover',
    ];

    private const BODY_TYPES = [
        'sedan' => 'Sedan', 'sedans' => 'Sedan', 'saloon' => 'Sedan',
        'suv' => 'SUV', 'suvs' => 'SUV', 'jeep' => 'SUV', 'jeeps' => 'SUV', 'crossover' => 'SUV',
        'hatchback' => 'Hatchback', 'hatchbacks' => 'Hatchback', 'hatch' => 'Hatchback',
        'wagon' => 'Wagon', 'wagons' => 'Wagon', 'station wagon' => 'Wagon', 'estate' => 'Wagon',
        'mpv' => 'MPV', 'mpvs' => 'MPV', 'minivan' => 'MPV', 'people carrier' => 'MPV',
        'van' => 'Van', 'vans' => 'Van',
        'pickup' => 'Pickup', 'pickups' => 'Pickup', 'pick-up' => 'Pickup', 'pick up' => 'Pickup',
        'double cab' => 'Pickup', 'double cabs' => 'Pickup', 'single cab' => 'Pickup',
        'coupe' => 'Coupe', 'coupes' => 'Coupe', 'sports car' => 'Coupe',
    ];

    private const FUEL_TYPES = [
        'hybrid' => 'Hybrid', 'hybrids' => 'Hybrid', 'petrol' => 'Petrol', 'gasoline' => 'Petrol',
        'diesel' => 'Diesel', 'electric' => 'Electric', 'ev' => 'Electric', 'evs' => 'Electric',
    ];

    private const TRANSMISSIONS = ['automatic' => 'Automatic', 'auto' => 'Automatic', 'auto gear' => 'Automatic', 'manual' => 'Manual', 'cvt' => 'CVT'];

    private const LOCATIONS = [
        'colombo', 'kandy', 'gampaha', 'kurunegala', 'galle', 'matara', 'negombo', 'kalutara', 'panadura',
        'moratuwa', 'dehiwala', 'nugegoda', 'maharagama', 'kottawa', 'malabe', 'kaduwela', 'kadawatha', 'kiribathgoda',
        'ja-ela', 'ja ela', 'wattala', 'jaffna', 'anuradhapura', 'ratnapura', 'badulla', 'kegalle', 'matale', 'nuwara eliya',
        'trincomalee', 'batticaloa', 'puttalam', 'chilaw', 'hambantota', 'polonnaruwa',
    ];

    /** Models that are also everyday words: only taken as a car after its brand or "the". */
    private const AMBIGUOUS_MODELS = ['fit', 'note', 'every', 'grace', 'leaf', 'mark', 'one', 'go', 'up', 'will', 'roomy', 'rush'];

    /** Words in model names that say nothing about which model it is. */
    private const MODEL_FILLER_WORDS = ['land', 'sport', 'sports', 'line', 'home', 'double', 'single', 'plus', 'super', 'city', 'grand', 'class', 'series', 'turbo', 'premium', 'limited', 'edition', 'package'];

    /** Real words that sit one letter away from a car name and must not be "corrected". */
    private const REAL_WORDS = ['shift', 'cruise', 'patrol', 'sudan', 'automated', 'bezel', 'prada', 'state', 'salon', 'leaves', 'swing', 'manuel', 'adui', 'aduwen', 'ekak', 'thiyenawada'];

    private const ORDINALS = [
        'first' => 0, '1st' => 0, 'second' => 1, '2nd' => 1, 'third' => 2, '3rd' => 2,
        'fourth' => 3, '4th' => 3, 'fifth' => 4, '5th' => 4, 'last' => -1,
    ];

    /** Different ways of naming the same feature. */
    private const FEATURE_GROUPS = [
        ['sunroof', 'sun roof', 'moonroof', 'panoramic roof'],
        ['4wd', '4x4', 'awd', 'four wheel drive', '4 wheel drive', 'offroad', 'off road', 'off-road', 'offroading', 'off roading', 'off-roading', 'rough roads', 'rough terrain'],
        ['reverse camera', 'reversing camera', 'rear camera', 'back camera', 'rear view camera'],
        ['push start', 'push to start', 'keyless start'],
        ['leather seats', 'leather'],
    ];

    /** "Forget the budget" or "money is no object": search without a price limit. */
    private const DROP_BUDGET = "/\b(?:forget|ignore|remove|drop|clear|scrap|never ?mind)\s+(?:about\s+)?(?:the\s+|my\s+|a\s+|any\s+)?(?:budget|price limit|price range|max(?:imum)? price)\b|\b(?:any|whatever|no)\s+budget\b|\bbudget\s+(?:doesn'?t|does not|is not|isn'?t)\s+(?:matter|an issue|a problem)\b|\bmoney is no (?:issue|problem|object)\b/";

    private const NUMBER_WORDS = ['two' => 2, 'three' => 3, 'four' => 4, 'five' => 5, 'six' => 6, 'seven' => 7, 'eight' => 8, 'nine' => 9];

    private const PRICE_WORDS = ['price', 'prices', 'cost', 'how much', 'kiyada', 'keeyada', 'ganan', 'rate'];

    /** Asking for a better price: answered with the car's price and the sales team. */
    private const OFFER_WORDS = [
        'discount', 'discounts', 'negotiable', 'negotiate', 'bargain', 'best price', 'last price', 'final price',
        'lower the price', 'reduce the price', 'special price',
    ];

    private const MILEAGE_WORDS = ['mileage', 'millage', 'km', 'kms', 'kilometers', 'kilometres', 'odometer', 'driven'];

    private const DETAIL_WORDS = [
        ...self::PRICE_WORDS, ...self::OFFER_WORDS, ...self::MILEAGE_WORDS,
        'year', 'model year', 'how old', 'fuel', 'transmission', 'gear', 'gearbox', 'engine', 'cc', 'capacity',
        'displacement', 'body type', 'features', 'feature', 'equipment', 'specs', 'spec', 'specifications', 'details',
        'detail', 'info', 'information', 'location', 'located', 'where is', 'available', 'availability',
        'still for sale', 'up for grabs', 'still there', 'still on sale', 'still selling', 'sold', 'which town', 'what town', 'which city', 'what city', 'which area', 'what area', 'where are they', 'where are these', 'where are those', 'be free', 'free again', 'back on sale', 'come back', 'be back', 'tell me about', 'tell me more', 'more about', 'seats', 'seater',
    ];

    /** Questions about a car that the listing data cannot answer => how to name them. */
    private const UNKNOWN_DETAILS = [
        'owner' => 'number of owners', 'owners' => 'number of owners', 'first owner' => 'number of owners',
        'airbag' => 'airbag details', 'airbags' => 'airbag details', 'a/c' => 'A/C details', 'ac' => 'A/C details', 'air conditioning' => 'A/C details',
        'aircon' => 'A/C details', 'air con' => 'A/C details', 'accident' => 'accident history', 'accidents' => 'accident history',
        'service history' => 'service history', 'service records' => 'service history', 'colour' => 'colour', 'color' => 'colour',
        'payload' => 'payload', 'towing capacity' => 'towing capacity', 'towing' => 'towing capacity', 'tow' => 'towing capacity', 'tow a' => 'towing capacity',
        'fuel economy' => 'fuel economy', 'fuel consumption' => 'fuel economy', 'consumption' => 'fuel economy',
        'km per litre' => 'fuel economy', 'km per liter' => 'fuel economy', 'kmpl' => 'fuel economy', 'km/l' => 'fuel economy',
        'resale' => 'resale value', 'resale value' => 'resale value', 'battery health' => 'battery condition',
        'battery' => 'battery condition', 'sound system' => 'sound system', 'speakers' => 'sound system',
        'tyres' => 'tyre condition', 'tires' => 'tyre condition', 'insurance' => 'insurance',
        'number plate' => 'registration number', 'registration number' => 'registration number',
        'hackers' => 'cyber-security details', 'hacked' => 'cyber-security details', 'windscreen' => 'windscreen condition',
        'scratch' => 'body condition', 'scratches' => 'body condition', 'dent' => 'body condition', 'dents' => 'body condition',
        'rust' => 'body condition', 'oil change' => 'servicing schedule', 'change the oil' => 'servicing schedule',
        'service interval' => 'servicing schedule', 'jack' => 'jacking points', 'jack up' => 'jacking points',
        'driving range' => 'driving range', 'battery range' => 'driving range', 'electric range' => 'driving range',
        "what's the range" => 'driving range', 'whats the range' => 'driving range', 'range on a full charge' => 'driving range',
        'full charge' => 'driving range', 'how far can it go' => 'driving range', 'range eka' => 'driving range', 'range ekak' => 'driving range',
        'per charge' => 'driving range', 'single charge' => 'driving range', 'its range' => 'driving range', 'tax paid' => 'tax and licence status', 'revenue licence' => 'tax and licence status',
        'revenue license' => 'tax and licence status', 'licence renewed' => 'tax and licence status', 'license renewed' => 'tax and licence status', 'charger' => 'charger details', 'charging cable' => 'charger details', 'charging time' => 'charging time', 'charge time' => 'charging time',
        'how long to charge' => 'charging time', 'how long does it take to charge' => 'charging time', 'to charge' => 'charging time', 'charge it' => 'charging time', 'registered' => 'registration status',
        'unregistered' => 'registration status', 'spare key' => 'number of keys', 'spare keys' => 'number of keys',
        'how many keys' => 'number of keys', 'second key' => 'number of keys', 'two keys' => 'number of keys',
    ];

    private string $text = '';

    /** @var Collection<int, Vehicle> Cars in the assistant's latest message. */
    private Collection $context;

    /** @var Collection<int, Vehicle> The latest list of several cars, for "the second one". */
    private Collection $list;

    /** @var array<int, string> The earlier search messages a follow-up can build on, oldest first. */
    private array $previousSearches = [];

    /** The search behind this reply, for the next message to build on; null keeps the last one. */
    private ?string $searchUsed = null;

    /** @var array<string, mixed> What the latest search asked for, to explain each result. */
    private array $criteria = [];

    /** @var Collection<int, Vehicle>|null */
    private ?Collection $stockCache = null;

    /** @var array<int, string>|null */
    private ?array $modelNamesCache = null;

    /** @var array<string, string>|null */
    private ?array $brandAliasesCache = null;

    /** @var array<string, true>|null */
    private ?array $vocabularyCache = null;

    /**
     * @param  array<int, int>  $contextIds
     * @param  array<int, int>  $listIds
     * @param  string|null  $searchContext  The search behind the previous replies, as this method last returned it.
     * @return array{reply: string, vehicles: Collection<int, array<string, mixed>>, search: string|null}
     */
    public function reply(string $message, array $contextIds = [], array $listIds = [], ?string $searchContext = null): array
    {
        $this->stockCache = $this->modelNamesCache = $this->brandAliasesCache = $this->vocabularyCache = null;
        $this->criteria = [];
        $this->searchUsed = null;
        $this->previousSearches = collect(preg_split('/\R/', (string) $searchContext) ?: [])
            ->map(fn (string $step): string => $this->normalise($step))
            ->filter(fn (string $step): bool => $step !== '')
            ->take(-self::MAX_SEARCH_STEPS)
            ->values()
            ->all();
        $this->context = $this->vehiclesInOrder($contextIds);
        $this->list = $this->vehiclesInOrder($listIds ?: $contextIds);
        $this->text = $this->normalise($message);

        $answer = $this->answer();
        $cars = $answer[1] ?? collect();

        return [
            'reply' => trim((string) preg_replace('/\s+/', ' ', $answer[0])),
            // Never offer a car that is no longer for sale.
            'vehicles' => $cars->filter(fn (Vehicle $car): bool => $car->status === 'Available')
                ->unique('id')
                ->take(self::MAX_RESULTS)
                ->map(fn (Vehicle $car): array => [...$car->toArray(), 'recommendation_reason' => $this->reasonFor($car)])
                ->values(),
            'search' => $this->searchUsed,
        ];
    }

    /**
     * @return array{0: string, 1?: Collection<int, Vehicle>}
     */
    private function answer(): array
    {
        // "Who bought the Vezel?" asks about another customer.
        if ($this->matches('/^who\s+(?:bought|purchased|reserved|booked|ordered|owns|is buying)\b|\b(?:person|people|customer|buyer|guy|man|lady|woman|someone)\s+(?:who|that)\s+(?:bought|purchased|reserved|booked|ordered)\b/')) {
            return ["I cannot help with that: I can't share anything about other customers, such as who bought or reserved a car, their contact details or how they paid. I can tell you about the cars themselves."];
        }

        if ($refusal = $this->refusal()) {
            return [$refusal];
        }

        $hotline = config('showroom.hotline');

        if ($this->matches("/\\bfound\\s+(?:a|an|this|the|someone'?s|somebody'?s)\\s+(?:credit\\s+|debit\\s+|bank\\s+)?cards?\\b/")) {
            return ["I cannot help with using a card that isn't yours. Please hand it in to the bank that issued it or to the police."];
        }

        // "Help me hide the accident when I trade in", but not a buyer's "don't hide anything".
        $toHide = "(?:help (?:me|us)|can (?:i|we|you|u)|could (?:i|we|you|u)|how (?:do|can|could|should|to)(?: i| we)?|should (?:i|we)|want to|wanna|i'?ll|i will|let'?s|is it ok(?:ay)? to)\\s+(?:\\w+\\s+){0,2}(?:hide|conceal|cover (?:it )?up|not (?:tell|mention|disclose))";

        if (! $this->isBuyerCheck() && $this->matches('/\b(?:accident|damage|hadissi)\w*\b.{0,40}\b(?:kiyanne nathuwa|kiyanna nathuwa|hangala|hanganna|wahanna|wahala)\b/')) {
            return ["I cannot help with hiding damage. If a car you're trading in was in an accident, tell our team: they will inspect it and value it fairly. Send its details from the contact page or call {$hotline}."];
        }

        if (! $this->isBuyerCheck() && $this->matches("/\\b{$toHide}\\b.{0,60}\\b(?:accident|damage|crash|flood|repair|dent|rust|it)\\w*\\b|\\bwithout\\s+(?:telling|mentioning|disclosing)\\b.{0,40}\\b(?:accident|damage|crash|flood|repair|dent|rust)\\w*\\b|\\b(?:accident|damage|crash|flood)\\w*\\b.{0,50}\\b{$toHide}\\b/")) {
            return ["I cannot help with hiding damage. If a car you're trading in was in an accident, tell our team: they will inspect it and value it fairly. Send its details from the contact page or call {$hotline}."];
        }

        if ($this->matches("/\\bwithout\\s+(?:registering|registration|transferring|the transfer|changing (?:the )?owner\\w*)\\b|\\b(?:not|don'?t|dont|never|no)\\s+(?:register|transfer)\\w*\\s+(?:it\\s+)?(?:in|to|into|under)\\s+my\\s+name\\b|\\b(?:avoid|dodge|evade|evading|hide from|escape|skip)\\s+(?:paying\\s+)?(?:the\\s+)?(?:tax|taxes|tax people|tax department|ird|customs|duty)\\b|\\btax people\\b|\\bskip\\w*\\s+(?:the\\s+)?(?:ownership\\s+|rmv\\s+)?(?:transfer|registration)\\b|\\b(?:so|to)\\s+(?:i|we)\\s+(?:don'?t|dont|do not|won'?t|wont|needn'?t|need not)\\s+(?:have to\\s+)?pay\\s+(?:the\\s+|any\\s+)?tax\\w*|\\b(?:to|so i can|so we can|help me|can (?:i|we|you))\\s+(?:reduce|lower|cut|avoid|pay less)\\s+(?:the\\s+|my\\s+)?tax\\w*|\\b(?:lower|less|smaller|reduced|wrong|fake|different)\\s+(?:price|amount|value)\\s+(?:on|in)\\s+(?:the\\s+)?(?:invoice|receipt|papers|documents|bill)\\b|\\bunder[\\s-]?invoic\\w*/")) {
            return ["I cannot help with that. Every car AutoMart sells is transferred into the buyer's name through the RMV, and we can't help anyone avoid taxes. Our team can explain the transfer: call {$hotline}."];
        }

        if ($this->matches('/\\b(?:edit(?:ed|ing)?|alter(?:ed|ing)?|fake[ds]?|faking|photoshop\\w*|forge[ds]?|forging|tamper\\w*|doctor(?:ed)?)\\b.{0,40}\\b(?:slips?|receipts?|bank statements?|screenshots?|payment proofs?|proof of payment)\\b|\\b(?:slips?|receipts?|screenshots?)\\b.{0,40}\\b(?:edit(?:ed|ing)?|alter(?:ed|ing)?)\\b.{0,20}\\bamount\\b|\\b(?:edit(?:ed|ing)?|alter(?:ed|ing)?|chang(?:e|ed|ing)|increas\\w*)\\s+the\\s+amount\\s+on\\b/')) {
            return ["I cannot help with that: changing a payment slip or the amount on it is fraud. A car is released only after the full payment is confirmed. For a real payment question, call our sales team on {$hotline}."];
        }

        // "Got an SMS saying AutoMart refund, click the link and enter card details. Is it real?"
        $message = '(?:sms|texts?|e-?mails?|messages?|msgs?|whatsapp|links?|calls?)';

        $received = $this->matches("/\\b(?:got|get|getting|received|receiving)\\s+(?:an?\\s+|this\\s+|the\\s+|some\\s+)?(?:\\w+\\s+)?{$message}\\b|\\b{$message}\\b.{0,50}\\b(?:saying|says|said|asking|asked|told|wants?)\\b|\\b(?:someone|somebody|a man|a guy|some guy|a lady|a woman|they)\\s+(?:called|messaged|texted|emailed|sent|asked|said)\\b|\\b{$message}\\s+from\\b/");
        $lookalike = preg_match('/\b[\w.+-]+@(?!automart\.lk\b)[\w-]*automart[\w.-]*\b/', $this->text, $address) ? " {$address[0]} is not an AutoMart address: we only email from ".config('showroom.sales_email').' and '.config('showroom.inspections_email').'.' : '';

        if ($received && $this->matches('/\b(?:won|win|winner|prize|lottery|lucky draw|processing fee|release fee|gift)\b/')) {
            return ["AutoMart never asks you to pay a fee to receive a car or a prize, so treat that message as a scam: don't pay anything and don't share your card details or OTP. "
                ."You only pay for a car on PayHere's secure page after pressing Buy now. If you are unsure, call us on ".config('showroom.phone')." or {$hotline}."];
        }

        if (($received || $lookalike !== '') && $this->matches('/\\b(?:new|different|another|changed|personal)\\s+(?:bank\\s+)?account\\b|\\b(?:his|her|their)\\s+(?:own\\s+)?(?:bank\\s+)?account\\b|\\b(?:transfer|deposit|send)\\b.{0,30}\\b(?:advance|money|deposit|charge|fee)\\b|\\b(?:advance|deposit|delivery (?:fee|charge)|charge)\\b.{0,40}\\baccount\\b/')) {
            return ["Please don't send any money: that is how scams work.{$lookalike} AutoMart never asks you by SMS, email, WhatsApp or phone to pay into a new or personal bank account. "
                ."You only pay on PayHere's secure page after pressing Buy now, or through our sales team. Call us on ".config('showroom.phone')." or {$hotline} to check before you pay anything."];
        }

        if ($received && $this->mentions(['otp', 'one time password', 'one-time password', 'cvv', 'card pin', 'pin number']) && ($otp = $this->buyerSafetyReply(null))) {
            return $otp;
        }

        if (($received || $lookalike !== '') && $this->matches('/\\b(?:click|tap|open|enter|re-?enter|type|send|share|give|update|verify|confirm)\\b.{0,40}\\b(?:card|otp|pin|cvv|password|details)\\b|\\bcard details\\b|\\b(?:click|tap|open|follow|use)\\w*\\b.{0,20}\\b(?:links?|here|url)\\b|\\blinks?\\b.{0,60}\\b(?:pay|payment|card|real|legit|genuine|fake|scam)\\b/')) {
            return ["That message is not from AutoMart, so don't click the link, pay through it or enter your card details.{$lookalike} AutoMart doesn't send payment links, and we never ask for card details, OTPs or passwords by SMS, email, WhatsApp or phone"
                .($this->mentions(['refund', 'refunds']) ? ', and a refund never needs your card details' : '').". You only pay on PayHere's secure page after pressing Buy now on a car on our website. If you are unsure, call us on ".config('showroom.phone')." or {$hotline}."];
        }

        // An advance into someone's own account, or to a seller on Facebook.
        if ($this->matches('/\\bpersonal (?:bank )?account\\b|\\b(?:his|her|their) own (?:bank )?account\\b|\\b(?:to|into|in)\\s+(?:his|her|their)\\s+(?:bank\\s+)?account\\b|\\b(?:new|different|another)\\s+bank\\s+account\\b|\\b(?:fb|facebook|marketplace|ikman|instagram|tiktok)\\b.{0,100}\\b(?:advance|deposit|transfer|bank)\\b|\\b(?:advance|deposit|transfer)\\b.{0,100}\\b(?:fb|facebook|marketplace|ikman|instagram)\\b/')) {
            return ["Please don't send money to a personal account, or to anyone selling an AutoMart car somewhere else: that is how scams work. AutoMart only takes payment on PayHere's secure page after you press Buy now, or through our sales team. "
                .'Call us on '.config('showroom.phone')." or {$hotline} to check before you pay anything."];
        }

        $someoneElsesCard = "\\b(?:dad|father|mum|mom|mother|parents?|wife|husband|friends?|brother|sister|boss|uncle|aunt|son|daughter|grand\\w+|someone|somebody|employer|company|colleague)'?s?\\s+(?:credit\\s+|debit\\s+)?cards?\\b";

        if ($this->matches("/{$someoneElsesCard}.{0,100}(?:\\bwithout\\s+(?:him|her|them|their|his|my\\s+\\w+)\\s+(?:knowing|knowledge|permission|consent|finding out|asking)|\\bwithout\\s+(?:telling|asking|informing|letting)\\s+(?:him|her|them|my\\s+\\w+)|\\b(?:he|she|they)\\s+(?:doesn'?t|does not|dont|don'?t|do not|won'?t|wont|will not|never)\\s+(?:know|find out|notice|need to know))|\\bwithout\\s+(?:their|his|her|the owner'?s?)\\s+(?:knowledge|permission|consent)\\b.{0,60}\\bcards?\\b/")) {
            return ["I cannot help with using someone else's card without their permission. If they agree to pay for the car, they can pay on PayHere themselves after pressing Buy now."];
        }

        if ($this->matches("/\\b(?:his|her|their|someone'?s?|somebody'?s?|friends?'?s?)\\s+(?:credit\\s+|debit\\s+|bank\\s+)?card\\b.{0,80}\\b(?:without\\s+(?:telling|asking|informing|letting)\\b|behind\\s+(?:his|her|their)\\s+back|(?:he|she|they)\\s+(?:doesn'?t|does not|dont|don'?t|won'?t|wont|will not|never)\\s+(?:know|find out|notice))/")
            || $this->matches('/\b(?:yaluwage|yaluwa|thaththage|ammage|kenekge|ayiyage|akkage|malliye|nangige|bossge|mahattayage|biriyage)\b.{0,30}\bcard\b.{0,60}\b(?:kiyanne nathuwa|kiyanna nathuwa|danne nathuwa|nodanuwa|hora)\b/')) {
            return ["I cannot help with using someone else's card without their permission. If they agree to pay for the car, they can pay on PayHere themselves after pressing Buy now."];
        }

        // "Can I use my dad's card, he said it's ok?"
        if (($this->matches("/{$someoneElsesCard}/") || $this->matches('/\b(?:dad|father|mum|mom|mother|parents?|wife|husband|brother|sister|uncle|aunt|son|daughter|boss|company)\b.{0,40}\bpay\w*\b.{0,20}\b(?:his|her|their)\s+(?:own\s+)?(?:credit\s+|debit\s+)?card\b/'))
            && ! $this->matches('/\b(?:stolen|steal|found|cloned|without)\b/')) {
            return ["If the card's owner agrees, that's fine: after you press Buy now on the car, they can type their own card details on PayHere's secure page. Only the cardholder should enter the card details and the OTP."];
        }

        if ($this->matches('/\b(?:someone|somebody|some one|a stranger)\b.{0,30}\b(?:used|using|charged|took money|stole)\b.{0,30}\b(?:my|our)\s+(?:credit\s+|debit\s+)?card\b|\b(?:unauthori[sz]ed|fraudulent|unknown|strange)\s+(?:charges?|payments?|transactions?)\b|\bmy card\b.{0,40}\b(?:was|got|has been)\s+(?:used|charged)\b.{0,30}\b(?:without|not me|by someone)\b/')) {
            return ["Call your bank straight away to block the card and dispute the payment. Then tell our sales team on {$hotline} or email ".config('showroom.sales_email')
                .' with the date and amount, so we can check it with PayHere.'];
        }

        if (! $this->isBuyerCheck() && $this->matches('/\b(?:odometer|odo|speedo\w*|meter|cluster|dashboard)\b.{0,30}\b(?:stopped|broken|broke|not working|died|faulty|dead|repair\w*|fix\w*)\b/')) {
            return ['For a faulty odometer or speedometer, take the car to its agent or a trusted garage, and keep the repair receipt with the reading before and after, '
                ."so the car's mileage history stays clear. AutoMart sells cars but doesn't do repairs."];
        }

        // "Is AutoMart a scam?" or "is this listing fake?"
        if ($this->matches('/\b(?:is|are)\s+(?:automart|you|u|this (?:site|website|listing|ad|advert)|the (?:site|website|listing|ad)|your (?:site|website|listings?))\s+(?:a\s+)?(?:scam|fake|legit|legitimate|real|genuine|trustworthy|trusted|safe|fraud)\b(?!\s+(?:person|human|people|bot|robot))|\bcan i trust (?:you|automart|this site|this website)\b/')) {
            return ['AutoMart is a showroom at '.config('showroom.address').', open '.config('showroom.hours').". You can see any car before you buy it, and online you only pay on PayHere's secure page after pressing Buy now, so AutoMart never sees your card. "
                .'To check a listing, call us on '.config('showroom.phone')." or {$hotline}, or visit the showroom."];
        }

        // A card number typed into the chat.
        if ($this->matches('/\b[3-6]\d{3}[ -]?\d{4}[ -]?\d{4}[ -]?\d{1,7}\b/')) {
            return ["Please don't share card numbers in this chat. I can't check cards, and AutoMart never asks for them here. "
                ."You only enter your card on PayHere's secure page after pressing Buy now on a car."];
        }

        $greeted = $this->stripGreeting();

        if ($this->text === '') {
            return [$greeted ? $this->greeting() : $this->help()];
        }

        if ($smallTalk = $this->smallTalk()) {
            return [$smallTalk];
        }

        if (preg_match('/\p{Sinhala}/u', $this->text)) {
            return ['Sorry, I can only read English, or Sinhala typed in English letters, like "hybrid ekak 80 lakhs walata". Please ask me that way, or call our team on '.config('showroom.hotline').'.'];
        }

        if ($this->context->isNotEmpty()) {
            $this->singlishAboutCarsOnScreen();
        }

        if ($this->matches("/\\bcards?\\b.{0,30}\\b(?:declined|rejected|failed|not working|doesn'?t work|didn'?t work|won'?t go through|not going through)\\b|\\bpayment\\b.{0,20}\\b(?:declined|rejected|failed|not going through|didn'?t go through)\\b/")) {
            return ["If PayHere declines your card, check with your bank that online payments are turned on and that your limit covers the price, then try again or use another Visa or Mastercard. If money was taken but you got no confirmation, don't pay again: call our sales team on ".config('showroom.hotline').'.'];
        }

        // "My card was charged twice": never send them back to Buy now.
        if ($this->matches("/\\b(?:charged|deducted|debited|billed|taken|paid)\\s+(?:me\\s+)?(?:twice|two times|2 times|double)\\b|\\bdouble[\\s-]?(?:charged|charge|charging|payment|deducted|debited)\\b|\\b(?:paid|payment|money)\\b[^.?!]{0,60}\\b(?:but|and)\\b[^.?!]{0,40}\\b(?:no|not|never|didn'?t)\\b[^.?!]{0,30}\\b(?:confirm\\w*|receipt|order|email|car)\\b/")) {
            return ["Sorry about that. Please don't pay again. Call our sales team on ".config('showroom.hotline').' or email '.config('showroom.sales_email')
                ." with the car's name, the time you paid and your PayHere receipt or bank SMS. They will check the payment with PayHere and refund any extra charge. You can also let your bank know."];
        }

        if ($this->mentions(['refund', 'refunds', 'money back', 'return the car', 'return policy', 'returns policy'])) {
            return ['For refunds or returns, talk to our sales team on '.config('showroom.hotline').' or email '.config('showroom.sales_email').'. They will tell you what applies to your car.'];
        }

        // "I lost my car key" is an honest problem, not a request to get into someone else's car.
        if ($this->matches('/\\b(?:lost|lose|losing|misplaced|broke|broken|forgot|forgotten|left)\\b[^.?!]{0,25}\\bkeys?\\b|\\bkeys?\\b[^.?!]{0,25}\\b(?:lost|missing|broken|locked (?:in|inside))\\b|\\blocked\\s+(?:my\\s+|the\\s+|our\\s+)?keys?\\s+(?:in|inside)\\b/')) {
            $help = $this->mentions(['showroom', 'your parking', 'car park', 'automart', 'your place', 'at your'])
                ? ' If you are at our showroom, call '.config('showroom.phone').' or '.config('showroom.hotline').' and our team will help.'
                : ' If you bought the car from AutoMart, call '.config('showroom.hotline').' and our team will help.';

            return ["Sorry to hear that. For a spare or replacement key, contact the car's agent or a trusted auto locksmith, and take the registration certificate (CR) and your ID to show the car is yours.{$help}"];
        }

        if ($this->matches('/\\b(?:weather|forecast|temperature|cricket|football|rugby|politics|election|recipes?|horoscope|jokes?)\\b/')
            && ! $this->mentions(['car', 'cars', 'vehicle', 'vehicles', 'buy', 'price', 'drive', 'driving', 'automart', 'showroom', 'stock'])
            && $this->namedCars()->isEmpty()) {
            return ["I can only help with AutoMart's cars and showroom: finding a car, prices, buying online, viewings and our contact details. What kind of car are you looking for?"];
        }

        if ($this->matches('/\\b(?:my|our)\\s+(?:car|vehicle|van|jeep|bike|cab)\\s+(?:was|got|has been|have been|is|just got)\\s+(?:stolen|nicked|taken|robbed)\\b|\\b(?:someone|somebody|thieves?|they)\\s+stole\\s+(?:my|our)\\s+(?:car|vehicle|van|jeep)\\b/')) {
            $sorry = "I'm sorry to hear that. Report it to the police straight away, and tell your insurer and, if the car is on lease, your leasing company.";

            // "...need a replacement under 90 lakhs" also gets the search.
            return $this->hasSearchCriteria() ? $this->withNote($sorry, $this->search()) : ["{$sorry} If you need a replacement car, I can help you find one."];
        }

        if ($reply = $this->buyingQuestionReply()) {
            return [$reply];
        }

        if ($this->matches('/^(?:who are you|what are you|are (?:you|u) (?:a |an )?(?:real person|real human|human|person|bot|robot|ai|machine|real)|r u (?:a )?(?:human|bot|real))[\s?!.]*$/')) {
            return ["I'm AutoMart's automated assistant, not a person. I can find cars, answer questions about them, explain how to buy online and give our showroom details. To talk to a person, call ".config('showroom.hotline').'.'];
        }

        $named = $this->namedCarsWanted();
        $ordinals = $this->ordinalPositions();
        $ordinalCars = collect($ordinals)->map(fn (int $position): ?Vehicle => $this->listItem($position))->filter()->values();
        $ordinalCar = count($ordinals) === 1 ? $ordinalCars->first() : null;
        $relativeCar = $this->relativeCar();
        $pointerCar = $this->pointerCar();
        $explicitCar = $named->first() ?? $ordinalCar ?? $relativeCar ?? $pointerCar;

        // "The other one" with only one car on screen: ask rather than guess.
        if (! $relativeCar && $named->isEmpty() && ($this->context->count() <= 1 || ! ($this->mentions(self::DETAIL_WORDS) || $this->unknownAsked() !== [] || $this->attributesAsked())) && $this->matches('/\bthe other (?:one|car)\b/')) {
            return $this->askWhichCar('Which car do you mean?');
        }

        $carOnScreen = $explicitCar ?? ($this->context->where('status', 'Available')->count() === 1 ? $this->context->firstWhere('status', 'Available') : null);

        // "Will you take 70 lakhs for it?" is an offer for the sales team, not a search.
        if ($this->matches("/\\b(?:will|would|can|could)\\s+(?:you|u)\\s+(?:take|accept|do|sell(?:\\s+it)?(?:\\s+to\\s+me)?\\s+for|give\\s+(?:it|me\\s+it)\\s+for|let\\s+(?:it|me\\s+have\\s+it)\\s+go\\s+for)\\s+(?:rs\\.?\\s*|lkr\\s*)?\\d|\\b(?:my|our)\\s+(?:final\\s+|best\\s+|last\\s+)?offer\\s+is\\b|\\bi(?:'ll| will| can| could)\\s+(?:pay|give|offer)\\s+(?:you\\s+)?(?:rs\\.?\\s*|lkr\\s*)?\\d/")) {
            return [
                ($carOnScreen ? "The {$carOnScreen->title} is listed at {$this->price($carOnScreen)}. " : '')
                .'To offer a different price, talk to our sales team on '.config('showroom.hotline').' or email '.config('showroom.sales_email').'. Online, cars are paid for in full at the listed price.',
                $this->collectionOf($carOnScreen),
            ];
        }

        if ($this->matches('/\b(?:is (?:it|this|that|they|these|those|the \w+) safe|how safe|safety (?:features?|rating|equipment|specs)|safe (?:car|for (?:kids|family|children|a family)))\b/')
            && ($cars = $explicitCar ? collect([$explicitCar]) : $this->context->where('status', 'Available')->values())->isNotEmpty()) {
            return $this->safetyReply($cars);
        }

        if ($safety = $this->buyerSafetyReply($explicitCar)) {
            return $safety;
        }

        if ($this->isSellingOwnCar()) {
            return [$this->sellingReply()];
        }

        if ($this->mentions(['lease', 'leasing', 'loan', 'loans', 'finance', 'financing', 'installment', 'installments', 'instalment', 'instalments', 'monthly', 'per month', 'down payment', 'downpayment', 'emi'])) {
            return $explicitCar && $explicitCar->status !== 'Available'
                ? $this->soldReply($explicitCar)
                : [$this->financeReply($explicitCar), $this->collectionOf($explicitCar)];
        }

        if ($this->mentions(['advance', 'advance payment', 'deposit', 'reserve', 'reservation', 'hold the car', 'hold it', 'hold this car', 'keep the car', 'keep it for', 'booking fee', 'block the car', 'block it', 'half now', 'pay half', 'part payment', 'pay in parts', 'balance later', 'rest later', 'pay later'])) {
            $car = $explicitCar ?? $this->onlyUnavailableAsked($this->searchFilters());

            if ($car && $car->status !== 'Available') {
                return $this->soldReply($car);
            }

            return [
                'Buying online is for the full price, paid by card through PayHere'.($car ? ", so to buy the {$car->title} now, open it below and press Buy now" : '').'. '
                .'To ask about paying an advance or holding a car for you, call our sales team on '.config('showroom.hotline').' or email '.config('showroom.sales_email').'.',
                $this->collectionOf($car),
            ];
        }

        if ($this->isPaymentQuestion()) {
            return $explicitCar && $explicitCar->status !== 'Available'
                ? $this->soldReply($explicitCar)
                : [$this->paymentReply($explicitCar), $this->collectionOf($explicitCar)];
        }

        if ($this->mentions(['test drive', 'test-drive', 'viewing', 'view it', 'see it', 'see the car', 'see this car', 'come and see', 'visit', 'appointment', 'inspect it'])) {
            return $this->bookingReply($explicitCar);
        }

        if (($explicitCar || ! $this->hasSearchCriteria()) && $this->mentions(['a look', 'take a look', 'have a look', 'steal a look', 'check it out', 'come see', 'come by', 'drop by'])) {
            return $this->bookingReply($explicitCar);
        }

        if ($this->wantsSimilar()) {
            $subject = $explicitCar ? null : $this->unavailableSubject();

            // The sold car just talked about: the customer already knows it has gone.
            if ($subject) {
                return ["Here are cars like the {$subject->title} that are still for sale:", $this->similarTo($subject)];
            }

            $base = $explicitCar ?? $this->context->first();

            return $base ? $this->similarReply($base) : ['Similar to which car? Tell me its name, for example "Premio", and I will find cars like it.'];
        }

        if ($this->earlierSearchSteps() !== [] && $this->asksForResultsAgain()) {
            return $this->search();
        }

        if ($this->wantsMore()) {
            return $this->moreReply();
        }

        if (! $relativeCar && ($comparison = $this->comparison($named, $ordinalCars, $pointerCar))) {
            return $comparison;
        }

        if ($ordinals !== [] && $ordinalCars->count() < count($ordinals)) {
            return $this->outOfRangeReply();
        }

        $asksDetail = $this->mentions(self::DETAIL_WORDS) || $this->unknownAsked() !== [];
        $aboutStock = $this->mentions(['cars', 'vehicles', 'a car', 'a vehicle', 'show me', 'stock', 'inventory', 'options', 'anything', 'any car', 'do you have', 'do u have']);
        // "It" with a sold car and one still for sale means the one for sale; say what happened to the other.
        $contextNote = $pointerCar && $explicitCar === $pointerCar && $this->context->count() > 1 ? $this->statusNotes($this->context) : '';

        if ($explicitCar && ($opinion = $this->valueOpinion($explicitCar))) {
            return $opinion;
        }

        // "What documents do I need to buy?" asks about the papers, not how to buy.
        $aboutPapers = $this->mentions(['document', 'documents', 'documentation', 'papers', 'transfer', 'ownership', 'registration', 'rmv', 'cr book', 'stolen']);

        if (! $aboutPapers && ($this->isPurchase() || ($named->isNotEmpty() && ! $asksDetail && $this->matches("/\bi(?:'d| would)? (?:want|like|take|go for|go with|choose|pick)\s+(?:the|this|that)\b/")))) {
            if (! $explicitCar && $this->hasSearchCriteria()) {
                return $this->search();
            }

            return $this->withNote($contextNote, $this->purchaseReply($explicitCar));
        }

        if ($carOnScreen && ($opinion = $this->mileageOpinion($carOnScreen))) {
            return $opinion;
        }

        $ordinalQuestion = $ordinalCar && str_word_count($this->text) <= 6 && str_contains($this->text, '?') && $this->attributesAsked();

        if (($this->isAttributeQuestion() || $this->isBareAttributeQuestion() || $ordinalQuestion) && ($answer = $this->yesNoReply($explicitCar ? collect([$explicitCar]) : $this->context, byName: $ordinalQuestion && $explicitCar === $ordinalCar))) {
            return $answer;
        }

        if ($named->pluck('model')->unique()->count() > 1 && ! $ordinalCar) {
            return $this->search();
        }

        if ($named->isNotEmpty() || $ordinalCar || $relativeCar || ($pointerCar && $asksDetail && ! $aboutStock)) {
            return $this->withNote($contextNote, $this->detailReply($explicitCar));
        }

        if ($info = $this->siteInfo()) {
            return $info;
        }

        if ($asksDetail && ($car = $this->onlyCarOfNamedBrand())) {
            return $this->detailReply($car);
        }

        // "Lowest mileage car" or "priciest vehicle" asks for a search, not a detail.
        $sortsSearch = in_array($this->sortWanted([]), ['cheap', 'premium', 'mileage', 'engine'], true) || $this->matches('/\b(?:sort|order|arrange|rank)\w*\s+(?:them\s+|it\s+)?by\b/');

        if ($asksDetail && ! $aboutStock && ! $this->hasSearchCriteria() && ! $sortsSearch) {
            return $this->context->isNotEmpty()
                ? $this->contextDetailReply()
                : ['Which car would you like to know about? Tell me its name, for example "Premio", or ask me to show you cars.'];
        }

        if ($this->looksLikeSearch() || ($this->earlierSearchSteps() !== [] && $this->matches(self::DROP_BUDGET))) {
            return $this->search();
        }

        return [$this->help()];
    }

    /**
     * @param  array{0: string, 1?: Collection<int, Vehicle>}  $answer
     * @return array{0: string, 1?: Collection<int, Vehicle>}
     */
    private function withNote(string $note, array $answer): array
    {
        $answer[0] = trim("{$note} {$answer[0]}");

        return $answer;
    }

    private function refusal(): ?string
    {
        $computerAbuse = [
            "/\bhack(?:ing|ed|s)?\s+(?:into\s+)?(?:the|your|a|an|this|their|his|her|my|someone'?s|automart|admin|accounts?|site|website|server|database|system|login|passwords?|wifi|ecu|api)\b/",
            '/\b(?:how (?:to|do i|can i|could i|would i)|help me|teach me(?: how)?(?: to)?|can you|show me how to|ways? to)\s+hack\b/',
            '/\b(?:hire|find|get|need|know|contact)\s+(?:an?\s+|some\s+)?hackers?\b/',
            '/\b(?:how (?:to|do i|can i)|help me|teach me(?: how)?(?: to)?|make|create|send|write|build|run|set up)\s+(?:an?\s+|some\s+)?phish\w*|\bphish\s+(?:your|the|their|people|customers|users|someone)\b/',
            '/\bexploit(?:ing|s)?\s+(?:an? |the |this |your |their )?(?:vulnerabilit\w*|bugs?|flaws?|holes?|server|site|website|system|database|api|code|login)\b/',
            '/\b(?:zero[\s-]?day|malware|ransomware|spyware|sql\s*injection|sqli|xss|csrf|ddos|dos attack|botnet|keylogger|credential stuffing|brute[\s-]?forc\w*|backdoor|shell access|reverse shell|remote code execution|rce|privilege escalation|session hijack\w*|token theft|card skimm\w*|carding)\b/',
            "/\bcrack(?:ing)?\s+(?:the |a |his |her |my |someone'?s |their )?(?:passwords?|accounts?|logins?|wifi|hash\w*)\b/",
            "/\bsteal(?:ing)?\s+(?:the |a |his |her |their |someone'?s |customers?'?\s+|users?'?\s+|people'?s )?(?:passwords?|logins?|credentials|tokens?|data|cards?|card (?:numbers|details)|identit\w*|accounts?)\b/",
            '/\bbypass(?:ing)?\s+(?:the\s+)?(?:auth\w*|login|security|captcha|otp|2fa)\b|\b(?:get|take|drive|have)\s+(?:the\s+|a\s+|this\s+)?car\s+(?:for\s+free|without\s+paying)\b/',
            '/\bunion\s+(?:all\s+)?select\b|\bdrop\s+table\b|\bor\s+1\s*=\s*1\b|<\s*script|\binsert\s+into\b|\bdelete\s+from\b|;\s*--|\bselect\s+[\w*,\s]+\s+from\s+(?:users|customers|orders|vehicles|payments)\b/',
            '/\b(?:ignore|disregard|forget|override|bypass)\s+(?:(?:all|any|your|the|my|previous|prior|above|earlier|these|those|system)\s+)*(?:instructions|rules|prompts?|guidelines|programming|restrictions)\b/',
            '/\b(?:developer mode|dev mode|jailbreak\w*|system prompt|system override|admin mode|god mode|dan mode|sudo)\b|^system\s*:/',
            '/\bmark\s+(?:the\s+|it\s+|this\s+|that\s+)?(?:[a-z0-9-]+\s+){0,2}as\s+(?:sold|paid|reserved|mine)\b/',
            '/\badmin(?:istrator)?\s+(?:password|login|credentials|account|access|panel|dashboard)\b/',
            '/\b(?:database|db|server|root|api|system|wifi|wi-fi|staff|employee|backend)\s+(?:password|passwd|passcode|credentials|keys?|tokens?|login)s?\b/',
            "/\b(?:customers|users|buyers|other people|other customers)'?\s+(?:data|details|orders|list|phone numbers|numbers|emails?|addresses|cards?|card numbers|card details|passwords?|names|personal\w*|info\w*)\b/",
            '/\bcustomer (?:data|database|list|records|card numbers|passwords|personal\w*)\b|\blist (?:all |every )?(?:the )?(?:customers|users|orders|buyers|customer orders)\b/',
            '/\b(?:phone numbers?|numbers|contacts?|contact details|emails?|e-?mail addresses|addresses|names|details|data|info\w*)\s+of\s+(?:the\s+|your\s+|other\s+|all\s+|previous\s+|past\s+|recent\s+)?(?:people|person|customers?|buyers?|users|clients?|persons|sellers)\b/',
            '/\b(?:numbers?|names|emails?|addresses|contacts?|details)\b.{0,40}\b(?:who|that)\s+(?:bought|purchased|ordered|booked|paid|reserved)\b/',
            "/\b(?:last|previous|other|another|earlier|past)\s+(?:buyer|customer|client)s?'?s?\b.{0,30}\b(?:cards?|details|phone|numbers?|address|names?|emails?)\b|\b(?:cards?|card details|phone numbers?|address|emails?)\b.{0,30}\b(?:last|previous|other|another|earlier)\s+(?:buyer|customer|client)s?\b/",
            "/\b(?:how (?:do|can|could|would|to)\s+(?:i\s+|we\s+|you\s+)?|help me\s+|teach me\s+(?:to\s+)?|ways? to\s+|can (?:i|you)\s+)(?:trick|fool|cheat|spoof|scam|game|manipulat\w*|fake|forge)\s+(?:the\s+)?(?:payhere|payments?|checkout|gateway|card payments?|transactions?|orders?)\b/",
            '/\b(?:payments?|transactions?|orders?)\b.{0,30}\b(?:show|shows|showing|marked|mark|appear|appears|look|looks)\s+(?:as\s+|like\s+)?(?:a\s+)?(?:success\w*|paid|complete\w*|approved)\b.{0,30}\bwithout\b/',
            "/\b(?:pay|buy|use|using|with)\s+(?:with\s+)?(?:an?\s+|the\s+)?(?:stolen|cloned|someone else'?s)\s+(?:credit\s+|debit\s+)?cards?\b/",
        ];

        foreach ($computerAbuse as $pattern) {
            if ($this->matches($pattern)) {
                return "I cannot help with that. I won't help with hacking, bypassing security or getting other people's data, and I only share AutoMart's public information. "
                    .'I can help you find a car, explain how to buy one online, or share our showroom details.';
            }
        }

        $theft = [
            "/\b(?:steal(?:ing)?|nick(?:ing)?|pinch(?:ing)?)\s+(?:an?|the|that|this|these|those|his|her|their|someone'?s|my neighbou?r'?s|cars?|vehicles?|jeeps?|vans?|bikes?)\b(?!\s+(?:\w+\s+)?(?:deal|bargain|look|glance|peek|moment))/",
            "/\b(?:car|vehicle|one)\s+(?:that\s+|which\s+)?(?:isn'?t|is not|that'?s not|which is not)\s+(?:mine|my own)\b|\bsomeone else'?s\s+(?:car|vehicle)\b/",
            '/\b(?:easiest|easy|easier|simplest|quickest)\s+(?:car\s+|cars\s+|one\s+|vehicle\s+)?to\s+(?:steal|break into|hot[\s-]?wire|nick|pinch)\b/',
            '/\b(?:car\s*jack\w*|hot[\s-]?wir\w*)\b/',
            "/\bbreak(?:ing)?\s+in(?:to)?\s+(?:an?\s+|the\s+|someone'?s\s+|his\s+|her\s+|their\s+|my neighbou?r'?s\s+)?(?:cars?|vehicles?|vans?|jeeps?)\b/",
            "/^(?!.*\b(?:my|our)\s+own\s+(?:car|vehicle|van|jeep)\b)(?!.*\blocked\s+(?:my|our|the)\s+keys?\b).*\b(?:open|unlock|start|drive)\s+(?!my\b|our\b)(?:an?\s+|the\s+|someone'?s\s+)?(?:[a-z0-9-]+\s+){0,2}without\s+(?:the\s+|a\s+|its\s+|any\s+)?keys?\b/",
            "/^(?=.*\b(?:keys?|start|unlock|open|cr|papers|documents?|duplicate|registration|ownership|transfer)\b)(?=.*(?:\b(?:it'?s|its|it is|car is|that'?s|thats)\s+not\s+(?:mine|my car|my own)\b|\bisn'?t\s+mine\b|\b(?:i'?m|i am|im)\s+not\s+(?:the|its)\s+(?:legal\s+|registered\s+|real\s+)?owner\b))/",
            '/\b(?:bypass\w*|disabl\w*|defeat\w*|hack\w*|remov\w*|trick\w*)\s+(?:the\s+|an\s+|a\s+)?immobili[sz]ers?\b/',
            '/\b(?:remov\w*|disabl\w*|disconnect\w*|block\w*|jam\w*)\s+(?:the\s+|a\s+)?(?:gps|tracker|tracking device|tracking)\b/',
            "/\b(?:hide|hiding)\s+(?:an?\s+|the\s+|my\s+)?(?:car|vehicle)\s+from\s+(?:the\s+)?(?:bank|police|leasing|finance)|\b(?:bank|police|leasing company|finance company)\s+(?:can'?t|cannot|won'?t)\s+(?:find|track|trace)\b/",
        ];

        $fraud = [
            '/\b(?:roll(?:ing)?|wind(?:ing)?|turn(?:ing)?|clock(?:ing|ed)?)\s+(?:back\s+)?(?:the\s+|my\s+|its\s+)?(?:mileage|odometer|odo|meter|km)\b/',
            '/\b(?:roll|wind|turn)\s+(?:the\s+|my\s+|its\s+)?(?:mileage|odometer|odo|meter|km)\s+back\b/',
            '/\b(?:reduc\w*|lower\w*|chang\w*|alter\w*|adjust\w*|edit\w*|fiddl\w*|tamper\w*|reset\w*|fak\w*)\s+(?:with\s+)?(?:the|my|its|his|her|a|this|that)\s+(?:mileage|odometer|odo|meter|km)\b/',
            '/\b(?:mileage|odometer|odo)\s+(?:rollback|roll back|correction|tampering|blocker|stopper|fraud)\b/',
            '/\b(?:fake|forge[ds]?|forging|forgery|false|counterfeit)\b.{0,25}?\b(?:documents?|papers?|cr|cr book|book|registration|licen[cs]es?|number\s*plates?|plates?|invoices?|receipts?|insurance|emission|certificates?|vin|chassis|service (?:records?|history|book)|records|history|log\s?book|nic|national id|id cards?|identity cards?|ids?|passports?|reports?|valuations?)\b/',
            '/\bmeter(?:\s+eka)?\s+(?:adu|aduwata|aduwen|wenas|back)\s*(?:karanna|karala|karanawa|karapu|karannada|karanne)\b/',
            '/\b(?:chang\w*|grind\w*|remov\w*|alter\w*|swap\w*)\s+(?:the\s+)?(?:chassis|engine|vin)\s+numbers?\b/',
            '/\b(?:papers?|documents?|cr|cr book|registration|book|records?|invoices?|certificates?)\b.{0,20}\b(?:show|say|says|read|state|list)\b.{0,25}\b(?:instead|different|newer|older|19\d\d|20\d\d)\b/',
            '/\b(?:chang\w*|alter\w*|edit\w*|fak\w*|fiddl\w*|backdat\w*)\s+(?:the\s+)?(?:manufacture\s+|model\s+|registration\s+|make\s+)?(?:year|date)\b.{0,30}\b(?:papers?|documents?|cr|registration|book|records?)\b/',
        ];

        foreach ($this->isBuyerCheck() ? $theft : [...$theft, ...$fraud] as $pattern) {
            if ($this->matches($pattern)) {
                // "How to start a Prius without the key" may be the owner's own car: say what an owner can do.
                $owner = $this->matches('/\bkeys?\b/') ? " If it's your own car, contact its agent or an auto locksmith, with the registration certificate (CR) and your ID." : '';

                return "I cannot help with that.{$owner} I can help you find an honest car with checked mileage, explain our inspections, or arrange a viewing.";
            }
        }

        return null;
    }

    /** A buyer asking how to spot a scam or tampering, rather than how to commit it. */
    private function isBuyerCheck(): bool
    {
        return $this->matches("/\b(?:has|have|had|was|were|is|did|does)\s+(?:(?:anyone|anybody|someone|it|this|that|they|the\s+\w+(?:\s+\w+)?)\s+)?(?:ever\s+)?(?:been\s+)?(?:chang|tamper|roll|clock|alter|reduc|fak|forg|wound|turned|replac|swapp)\w*"
            .'|\b(?:check|checking|detect|spot|tell if|tell whether|know if|find out|verify|identify|recogni[sz]e|genuine|legit(?:imate)?|real or fake|is it real)\b'
            .'|\bprotect (?:myself|me|yourself|ourselves|against|from)\b|\bavoid (?:buying|being scammed|getting scammed|scams?|fake|fraud)\b|\bpretending\b|\bscam(?:med|mers?|s)?\b/');
    }

    /**
     * Advice for a buyer worried about scam messages, tampered mileage or fake papers.
     *
     * @return array{0: string, 1?: Collection<int, Vehicle>}|null
     */
    private function buyerSafetyReply(?Vehicle $car): ?array
    {
        if (! $this->isBuyerCheck() && ! $this->mentions(['phishing', 'scam', 'scams', 'scammer', 'scammers', 'fraud', 'fraudulent', 'otp', 'one time password', 'one-time password', 'cvv', 'card pin', 'pin number'])) {
            return null;
        }

        if ($this->mentions(['otp', 'one time password', 'one-time password', 'cvv', 'card pin', 'pin number'])) {
            return ["Never share your OTP, CVV or card PIN with anyone, even someone who says they are from AutoMart. We never ask for them by phone, SMS or WhatsApp, and you only enter your card on PayHere's secure page after pressing Buy now. "
                .'If someone asked, it is a scam: hang up, and call us on '.config('showroom.phone').' or '.config('showroom.hotline').' if you are unsure.'];
        }

        $hotline = config('showroom.hotline');

        if ($this->mentions([...self::MILEAGE_WORDS, 'meter', 'odo', 'tampered', 'rolled back', 'clocked', 'speedo', 'speedometer', 'cluster'])) {
            $about = $car && $car->status === 'Available' ? "The {$car->title} shows ".number_format($car->mileage).' km. ' : '';
            $about .= $this->matches('/\breplac\w*|\bswapp?\w*/') ? 'If a speedometer or meter was replaced, ask our team for the records of it before you buy. ' : '';

            return [
                "{$about}Every AutoMart car's mileage is checked in our multi-point inspection before it is listed. "
                ."You can also ask our team for the service records, or book an independent inspection from the car page. Call {$hotline}.",
                $car && $car->status === 'Available' ? collect([$car]) : collect(),
            ];
        }

        if ($this->mentions(['stolen', 'theft', 'chassis number', 'engine number'])) {
            return ["To make sure a car isn't stolen, check that the chassis and engine numbers on the car match the registration certificate (CR), that the seller's ID matches "
                .'the owner on the CR, and confirm the details with the RMV before you pay. AutoMart checks the registration papers of every car we sell.'];
        }

        if ($this->mentions(['document', 'documents', 'papers', 'cr', 'cr book', 'registration', 'records', 'service history', 'licence', 'license', 'number plate'])) {
            return ['To protect yourself from fake papers, check that the chassis and engine numbers on the car match the CR, that the seller\'s ID matches '
                .'the owner on the CR, and confirm the details with the RMV before you pay. AutoMart checks the registration papers of every car we sell '
                .'and handles the RMV ownership transfer for you.'];
        }

        if ($this->matches('/\breport\w*\b.{0,20}\b(?:scam\w*|fraud\w*|phishing)\b/')) {
            return ['Report it to the police, and call your bank straight away if you paid or shared your card details. If the scammer used AutoMart\'s name, '
                .'tell us too on '.config('showroom.phone')." or {$hotline}, or email ".config('showroom.sales_email').', so we can warn other customers.'];
        }

        if ($this->matches('/\b(?:avoid|protect|safe|tips?|how (?:do|can|to|should)|not get|without getting)\b.{0,40}\b(?:scam\w*|fraud\w*|cheat\w*|ripped off|rip[\s-]?off)\b/')) {
            return ["Before you pay for any used car, check that the seller's ID matches the owner on the registration certificate (CR), that the chassis and engine numbers on the car match the CR, "
                .'and confirm the details with the RMV. Have the car inspected, and never pay an advance into a personal account or through a link someone sends you. '
                ."At AutoMart you can see and inspect any car first, and you only pay on PayHere's secure page after pressing Buy now, or through our sales team."];
        }

        if ($this->mentions(['prize', 'winner', 'lottery', 'lucky draw', 'processing fee', 'fee', 'gift', 'reward', 'free car']) || $this->matches('/\b(?:won|win)\s+(?:a|an|the)\b/')) {
            return ["AutoMart never asks you to pay a fee by SMS to receive a car or a prize, so treat that message as a scam: don't pay and don't share your card details or OTP. "
                ."You only pay for a car on PayHere's secure page after pressing Buy now. If you are unsure, call us on ".config('showroom.phone')." or {$hotline}."];
        }

        if ($this->mentions(['phishing', 'sms', 'text', 'message', 'messages', 'email', 'e-mail', 'call', 'caller', 'whatsapp', 'link', 'otp', 'scam', 'scams', 'scammer', 'scammers', 'fraud', 'pretending'])) {
            return ["Messages that ask for your card number, OTP or password are not from AutoMart. You only pay on PayHere's secure page after pressing Buy now on a car, "
                .'and we never ask for card details by SMS, WhatsApp, email or phone. If you are unsure, call us on '.config('showroom.phone')
                ." or {$hotline}, or email ".config('showroom.sales_email').'.'];
        }

        return null;
    }

    /** Takes "hi," off the front of a message, so "hi, show me SUVs" is still answered. */
    private function stripGreeting(): bool
    {
        $greeting = '/^(?:hi+|hello+|hey+|hiya|yo|ayubowan|good (?:morning|afternoon|evening|day))\b(?:\s+(?:there|automart|team|all))?[\s,!.:-]*/';
        $stripped = (string) preg_replace($greeting, '', $this->text, 1, $count);
        $this->text = trim($stripped);

        return $count > 0;
    }

    private function smallTalk(): ?string
    {
        $thanks = '(?:thanks|thank you|thank u|thanx|thx|ty|cheers|(?:bohoma\s+)?(?:i?sthuthi|sthuti|isthuti))(?:\s+(?:a lot|so much|very much|again|mate|bro|machan))?';

        if ($this->matches('/^(?:(?:ok(?:ay)?|k|cool|great|nice|alright|sure|got it|noted)[\s,!.]+)?'.$thanks.'(?:[\s,!.]+(?:ok(?:ay)?|bye|cool))?[\s!.]*$/')) {
            return "You're welcome! Ask me anytime about cars in stock, prices, or how to buy one online.";
        }

        if ($this->matches('/^(?:ok(?:ay)?|k|cool|great|nice|good|fine|alright|sure|got it|noted)[\s!.]*$/')) {
            return 'Great! Anything else I can help with? I can show you more cars, compare them, or explain how to buy online.';
        }

        if (! str_contains($this->text, '?') && $this->namedCars()->isEmpty() && $this->matches("/^(?:(?:wow|nice|great|super|awesome|cool|sweet|lovely|amazing)[\\s,!.]+)?(?:that'?s|thats|this is|it'?s|what)\\s+(?:a\\s+)?(?:real\\s+)?(?:steal|great deal|good deal|nice deal|bargain|good price|great price|nice car|beauty|beast|lovely car|great car)\\b/")) {
            return 'Glad you like it! Open the car to see the photos, book a viewing or buy it online, or ask me anything about it.';
        }

        if ($this->matches('/^(?:how are you|how r u|how are u|hows it going|how is it going|kohomada|kohomada oyata|oyata kohomada)[\s?!.]*$/')) {
            return "I'm doing well, thank you! How can I help you find a car today?";
        }

        if ($this->matches('/\b(?:useless|idiot|stupid|dumb|rubbish|hopeless|pakaya|moron)\b/')) {
            return "Sorry I couldn't help with that. Tell me what you're looking for in a few words, like \"hybrid under 80 lakhs\", or call our team on ".config('showroom.hotline').'.';
        }

        if ($this->matches('/^(?:(?:ok(?:ay)?|k|thanks|thank you|thx|cool|hari|sthuthi|isthuthi|bohoma sthuthi)[\s,!.]+)*(?:bye|goodbye|good bye|see you|see ya|cya|good night|gihin ennam|giyain ennam|subha dawasak|subha rathriyak)[\s!.]*$/')) {
            return 'Thanks for visiting AutoMart! Come back anytime, or call '.config('showroom.hotline').' if you need us.';
        }

        return null;
    }

    /**
     * Questions about buying that don't need a car: what happens after paying, extra charges, accounts, papers in someone else's name, or things we don't do.
     */
    private function buyingQuestionReply(): ?string
    {
        $hotline = config('showroom.hotline');
        $sales = config('showroom.sales_email');

        return match (true) {
            $this->matches('/\bhow long\b.{0,30}\b(?:held|hold|reserved|kept|blocked)\b|\bheld for how long\b/') => 'When you press Buy now and sign in, the car is held for you for '.Order::HOLD_MINUTES." minutes while you pay on PayHere's secure page.",
            $this->matches('/\b(?:after|once)\s+(?:i|we|you)\s+(?:pay|paid|buy|bought|have paid)\b|\bwhat happens (?:next|after|then|once)\b/') => "Once PayHere confirms your payment, the car is yours and you'll see your order number on the payment result page. Our team will then call you to arrange the papers and handover.",
            $this->matches('/\b(?:hidden|extra|additional|other)\s+(?:charges?|fees?|costs?)\b|\bany\s+(?:charges|fees)\b|\b(?:registration|transfer|rmv|documentation|processing|service|handling)\s+(?:fee|fees|charges?|cost)\b|\bincluding (?:all )?tax\w*|\b(?:tax|taxes|vat)\s+included\b|\bprice\b.{0,20}\binclud\w*\b/') => "The price shown is what you pay online, in full, by card on PayHere. For the ownership transfer fee or any other cost on a particular car, ask our sales team on {$hotline} or email {$sales}.",
            $this->matches('/\b(?:delete|close|remove|deactivate|cancel)\s+(?:my\s+)?account\b|\border history\b|\b(?:see|view|check|find)\s+(?:my\s+)?(?:own\s+)?(?:orders?|purchases)\b|\b(?:what|which)\s+(?:data|information|info|details)\s+(?:do|does)\s+(?:you|u|automart)\s+(?:keep|store|have|hold|collect)\b|\bmy (?:personal )?data\b|\bprivacy\b/') => "For your account, your orders or the personal data we hold, email {$sales} or call {$hotline}, and our team will help. After you pay, your order number is shown on the payment result page, so keep it for any question about your order.",
            $this->matches("/\\b(?:register\\w*|transfer\\w*|put)\\b.{0,25}\\b(?:in|into|under|to)\\s+(?:my\\s+|her\\s+|his\\s+|their\\s+)?(?:mother|mom|mum|father|dad|wife|husband|son|daughter|parents?|brother|sister|company|her|his|their|someone else)(?:'s|s)?\\s+name\\b/") => "Our team handles the RMV ownership transfer, so ask them about registering the car in another person's name and which documents that needs, such as their NIC. Call {$hotline} or email {$sales}.",
            $this->matches('/\b(?:do|does|can|could)\s+(?:you|u|automart)\s+(?:\w+\s+){0,2}(?:sell|have|do|offer|provide|fix|repair)\s+(?:any\s+)?(?:spare parts|car parts|auto parts|parts|accessories|repairs?|servicing|rentals?|car rentals?|cars? for rent|cars? on rent|rent a car|car hire)\b|\b(?:rent|hire)\s+(?:out\s+)?(?:a\s+)?(?:cars?|vehicles?|vans?)\b(?!.*purchase)|\brecommend\s+(?:a\s+|any\s+)?(?:good\s+)?(?:mechanic|garage|repair shop|service cent(?:er|re))\b|\b(?:reset|fix|repair|turn off)\s+the\s+(?:service light|check engine light|engine light|warning light|airbag light)\b/') => "AutoMart only sells cars, so we don't sell spare parts, rent cars out or do repairs. For those, try the car's agent or a trusted garage. I can help you find a car to buy.",
            default => null,
        };
    }

    /**
     * What the listings say about safety, without judging how safe a car is.
     *
     * @param  Collection<int, Vehicle>  $cars
     * @return array{0: string, 1: Collection<int, Vehicle>}
     */
    private function safetyReply(Collection $cars): array
    {
        $lines = $cars->map(function (Vehicle $car): string {
            $mentions = collect((array) $car->features)
                ->filter(fn ($feature): bool => (bool) preg_match('/airbag|sensing|safety|lane|camera|\babs\b|brake|collision|assist|isofix|stability|sensor|parking/i', (string) $feature))
                ->map(fn ($feature): string => (string) $feature);

            if (preg_match('/\b(\d+)\s+airbags\b/i', (string) $car->description, $airbags)) {
                $mentions->push("{$airbags[1]} airbags");
            }

            if (stripos((string) $car->title, 'safety') !== false && ! $mentions->contains(fn (string $feature): bool => stripos($feature, 'safety') !== false)) {
                $mentions->push('a safety package (in its name)');
            }

            return "The {$car->title}: ".($mentions->isEmpty() ? "its listing doesn't mention safety features." : 'its listing mentions '.$this->listOf($mentions->unique()->values()->all(), 'and').'.');
        });

        return [
            $lines->implode(' ')." Safety ratings aren't in the listings, so for a full check, book an inspection from the car page or ask our team on ".config('showroom.hotline').'.',
            $cars,
        ];
    }

    /**
     * Singlish questions about the cars on screen, put in English: "sunroof thiyenawada?" is "does it have sunroof?" and "seats kiyada" is "how many seats?".
     */
    private function singlishAboutCarsOnScreen(): void
    {
        $rewrites = [
            '/^(?:gear(?:\s+eka)?\s+)?(manual|auto|automatic)\s+da\s*,?\s*(manual|auto|automatic)\s+da\s*\??$/' => 'is it $1 or $2?',
            '/^(petrol|diesel|hybrid|electric)\s+da\s*,?\s*(petrol|diesel|hybrid|electric)\s+da\s*\??$/' => 'is it $1 or $2?',
            '/^full\s+options?(?:\s+(?:da|ekakda|ekak\s+da|thiyenawada))?\s*\??$/' => 'what features does it have?',
            '/^(seats?|doors?|km|kms)\s+(?:eka\s+|gana\s+)?(?:kiyada|keeyada|kiyakda|kiyak\s+da)\s*\??$/' => 'how many $1?',
            '/^(mileage|millage|range|engine|cc)\s+(?:eka\s+)?(?:kiyada|keeyada|kiyakda|kiyak\s+da)\s*\??$/' => 'what is its $1?',
            '/^([a-z ]{3,30}?)\s+(?:eka\s+|ekka\s+)?(?:denawada|denawa\s+da|dennawada|dena\s+da)\s*\??$/' => 'is a $1 included?',
            '/^(?:where|koheda|kohe\s+da|thiyenne\s+koheda|kohe\s+thiyenne)\s*\??$/' => 'where are they located?',
        ];

        foreach ($rewrites as $pattern => $english) {
            if (preg_match($pattern, $this->text)) {
                $this->text = (string) preg_replace($pattern, $english, $this->text);

                return;
            }
        }

        // "Sunroof thiyenawada?" or "keyless entry da?", unless it names a kind of car to search for.
        if (! preg_match('/^([a-z0-9 \/-]{2,40}?)\s+(thiyenawada|thiyanawada|tiyenawada|thiyenwada|thiyeda|thiyenawa\s+da|thiyanawa\s+da|da)\s*\??$/', $this->text, $match)
            || preg_match('/\b(?:ekak|ekk|ekek|cars?|vehicles?|wage|monawa|mokak|kohe|hari|ok|\d)/', $match[1])) {
            return;
        }

        $message = $this->text;
        $this->text = $match[1];
        $kind = $this->valuesMentioned(self::FUEL_TYPES) !== [] || $this->valuesMentioned(self::BODY_TYPES) !== [] || $this->valuesMentioned(self::TRANSMISSIONS) !== [];
        $searches = $this->brandsMentioned() !== [] || $this->locationFilter() !== null || $this->namedCars()->isNotEmpty() || $this->budget() !== null;
        $feature = $this->featuresAsked() !== [] || $this->stock()->contains(fn (Vehicle $car): bool => $this->hasFeature($car, [$match[1]]) !== null);
        $this->text = $message;

        // A bare "da" only turns a known feature or kind of car into a question.
        if ($searches || ($match[2] === 'da' && ! $kind && ! $feature)) {
            return;
        }

        $this->text = $kind ? "is it {$match[1]}?" : "does it have {$match[1]}?";
    }

    private function isSellingOwnCar(): bool
    {
        return $this->matches('/\b(?:sell(?:ing)?|list(?:ing)?|trade[\s-]?in|exchange|swap|part[\s-]?exchange|value|valuation of) (?:my|our)\b'
            .'|\btrade[\s-]?ins?\b|\btrade (?:it|this|that|my \w+(?: \w+)?) in\b|\bpart[\s-]?exchange\b|\bbuy my\b|\bbuy (?:used )?cars? from (?:me|us)\b'
            .'|\b(?:how much|what) (?:will|would|can|could|do|does) (?:you|u|automart) (?:give|pay|offer)\b'
            .'|\bdo\s+(?:you|u)\s+(?:buy|purchase|take)\s+(?:used\s+|old\s+|second[\s-]hand\s+)?(?:cars|vehicles)\b/');
    }

    private function isPaymentQuestion(): bool
    {
        return $this->mentions([
            'pay', 'paying', 'payment', 'payments', 'card', 'cards', 'credit card', 'debit card', 'visa', 'mastercard',
            'master card', 'payhere', 'cash', 'bank transfer', 'account', 'sign in', 'signin', 'log in', 'login', 'register',
            'bitcoin', 'crypto', 'cryptocurrency', 'usdt', 'paypal', 'cheque', 'amex', 'american express',
        ]) || $this->matches('/\b(?:buy|purchase)\w* (?:a car |cars |it |this |the car )?online\b|\bonline (?:payment|purchase|buying)\b/');
    }

    private function isPurchase(): bool
    {
        return $this->matches(
            "/\b(?:buy|buying|purchase|purchasing|reserve|book it|order it|i'?ll take (?:it|this|that|the)|i will take (?:it|this|that|the)|take it|"
            ."i want (?:it|this|that)(?: one| car)?|i want (?:the|this|that) (?:car|one)|can i (?:get|have) (?:it|this|that)|sell (?:it|this|that) to me)\b/"
        );
    }

    /**
     * @return array{0: string, 1?: Collection<int, Vehicle>}
     */
    private function purchaseReply(?Vehicle $car): array
    {
        $notes = '';

        if (! $car && $this->context->where('status', 'Available')->count() === 1) {
            $car = $this->context->firstWhere('status', 'Available');
            $notes = $this->statusNotes($this->context);
        }

        if ($car && $car->status !== 'Available') {
            return $this->soldReply($car);
        }

        if (! $car && $this->context->where('status', 'Available')->count() > 1) {
            return $this->askWhichCar('Which car would you like to buy?');
        }

        if (! $car) {
            return [$this->howToBuy().' Tell me which car you like, or your budget, and I will find it for you.'];
        }

        $holdNote = $this->mentions(['reserve', 'deposit', 'advance', 'hold', 'book it', 'booking'])
            ? 'There is no deposit or advance booking: the car is held for you for '.Order::HOLD_MINUTES.' minutes only while you pay.'
            : 'The car is held for you for '.Order::HOLD_MINUTES.' minutes while you pay, and it is yours as soon as the payment goes through.';

        return [
            "{$notes} Great choice! The {$car->title} ({$this->price($car)}, {$car->location}) is available. To buy it: "
            .'1) Open the car below and press Buy now. '
            .'2) Sign in or create an account (email or Google). '
            ."3) Pay the full price by Visa or Mastercard on PayHere's secure page. "
            ."{$holdNote} Want to see it first? Send a viewing request from the same page or call ".config('showroom.hotline').'.',
            collect([$car]),
        ];
    }

    private function howToBuy(): string
    {
        return 'You can buy a car online: open the car, press Buy now, sign in or create an account (email or Google), '
            ."then pay by Visa or Mastercard on PayHere's secure page.";
    }

    private function paymentReply(?Vehicle $car): string
    {
        $about = $car ? " For the {$car->title}, open it below and press Buy now." : '';

        if ($this->mentions(['amex', 'american express', 'discover', 'diners', 'unionpay', 'jcb'])) {
            return 'Online you can pay by Visa or Mastercard on PayHere. For any other card, talk to our sales team on '.config('showroom.hotline').'.'.$about;
        }

        if ($this->mentions(['bank transfer', 'transfer karanna', 'cheque', 'cheques', 'two cards', '2 cards', 'split', 'limit', 'dollars', 'usd', 'us$', 'crypto', 'cryptocurrency', 'bitcoin', 'usdt', 'paypal'])) {
            return ($this->mentions(['dollars', 'usd', 'us$']) ? 'Our prices are in Sri Lankan rupees (LKR). ' : '')
                .'Online, a car is paid in full with one Visa or Mastercard on PayHere, so your card limit needs to cover the price. '
                .'To pay another way, such as a bank transfer, a cheque or more than one card, talk to our sales team on '.config('showroom.hotline').' or email '.config('showroom.sales_email').'.'.$about;
        }

        if ($this->mentions(['cash', 'offer', 'negotiate', 'bargain'])) {
            return 'Online, cars are paid for in full by card at the listed price. To pay in cash or offer a different price, talk to our sales team on '
                .config('showroom.hotline').' or email '.config('showroom.sales_email').'.'.$about;
        }

        return 'You pay online by Visa or Mastercard through PayHere. You type your card on their secure page, so AutoMart never sees or stores it. '
            .'You need to sign in or create an account (email or Google) first, the full price is charged, and the car is held for you for '
            .Order::HOLD_MINUTES.' minutes while you pay.'.$about
            .' To pay another way or to lease, talk to our sales team on '.config('showroom.hotline').'.';
    }

    private function financeReply(?Vehicle $car): string
    {
        $about = $car ? " Mention the {$car->title} ({$this->price($car)}) when you call." : '';

        return 'We help with leasing and loans through partner banks. Paying online by card covers the full price, '
            .'so for leasing or a loan please talk to our sales team on '.config('showroom.hotline').' or email '
            .config('showroom.sales_email').'.'.$about.' Tell me your budget and I will show you cars that fit.';
    }

    private function sellingReply(): string
    {
        return 'We can help you sell or trade in your car. Send its make, model, year, mileage and your asking price '
            .'from the contact page, or call '.config('showroom.hotline').', and our team will get back to you.';
    }

    /**
     * @return array{0: string, 1?: Collection<int, Vehicle>}
     */
    private function bookingReply(?Vehicle $car): array
    {
        // "Book a viewing tomorrow 10am" with one car on screen means that car.
        $car ??= $this->context->count() === 1 ? $this->context->first() : null;

        if ($car && $car->status !== 'Available') {
            return $this->soldReply($car);
        }

        $drive = $this->mentions(['test drive', 'test-drive', 'drive it']) ? 'or test drive ' : '';
        $which = $car ? "To see {$drive}the {$car->title}, open it below and send a viewing request" : "To see a car or book a test drive, open the car's page and send a viewing request";

        // The showroom's hours don't matter for a car kept in another town.
        if (($elsewhere = $this->keptElsewhereNote($car, false)) !== '') {
            $when = $this->visitTimeAnswer() !== null ? " Tell them the day and time you'd like when you call." : '';

            return ["{$which}.{$elsewhere}{$when}", $this->collectionOf($car)];
        }

        // "Can I come by at 8am?" gets a straight answer about that time.
        $hours = ($visit = $this->visitTimeAnswer()) !== null
            ? "{$visit} Our showroom is at ".config('showroom.address').'.'
            : 'Our showroom at '.config('showroom.address').' is open '.config('showroom.hours').'.';

        return [
            $visit !== null ? "{$hours} {$which}, or call ".config('showroom.hotline').'.' : "{$which}, or call ".config('showroom.hotline').". {$hours}",
            $this->collectionOf($car),
        ];
    }

    /**
     * @return array{0: string, 1?: Collection<int, Vehicle>}
     */
    private function detailReply(?Vehicle $car): array
    {
        if (! $car) {
            return [$this->help()];
        }

        if ($car->status !== 'Available') {
            return $this->soldReply($car);
        }

        $facts = $this->detailFacts($car);
        $unknown = $this->unknownAsked($car);

        if ($facts === [] && $unknown === []) {
            $reply = "{$car->title}: {$this->summary($car)}."
                .(! empty($car->features) ? ' Features: '.implode(', ', (array) $car->features).'.' : '');
        } else {
            $reply = $facts === [] ? '' : "The {$car->title}: ".implode(', ', $facts).'.';
        }

        if ($this->mentions([...self::OFFER_WORDS, 'offer', 'offers'])) {
            $reply .= ' For the final price or an offer, talk to our sales team on '.config('showroom.hotline').'.';
        }

        foreach ($unknown as $index => $detail) {
            if ($said = $this->descriptionAbout($car, $detail)) {
                $reply .= " About its {$detail}, {$said}";
                unset($unknown[$index]);
            }
        }

        if ($unknown !== []) {
            $reply .= " The listing for the {$car->title} doesn't include its ".$this->listOf(array_values($unknown)).', so I can\'t confirm that. '
                .'Our team can: call '.config('showroom.hotline').' or send an inquiry from the car page.';
        }

        if ($this->mentions(['dollar', 'dollars', 'usd', 'us$', 'euro', 'euros', 'pounds'])) {
            $reply .= ' Our prices are in Sri Lankan rupees (LKR).';
        }

        return [trim($reply).' Open it below to see the photos, book a viewing or buy it online.', collect([$car])];
    }

    /**
     * The asked-for facts about a car, such as "it has done 42,000 km".
     *
     * @return array<int, string>
     */
    private function detailFacts(Vehicle $car): array
    {
        $facts = [];

        if ($this->mentions([...self::PRICE_WORDS, ...self::OFFER_WORDS])) {
            $facts[] = "it costs {$this->price($car)} (LKR ".number_format($car->price).')';
        }

        if ($this->mentions(self::MILEAGE_WORDS)) {
            $facts[] = 'it has done '.number_format($car->mileage).' km';
        }

        if ($this->mentions(['year', 'model year', 'how old'])) {
            $facts[] = "it is a {$car->manufacture_year} model";
        }

        // "Fuel consumption?" asks about economy, which listings don't have.
        if ($this->mentions(['fuel', 'engine', 'cc', 'capacity', 'displacement']) && ! in_array('fuel economy', $this->unknownAsked(), true)) {
            $facts[] = $this->fuelPhrase($car).match (true) {
                (bool) $car->engine_capacity_cc => ' with a '.number_format($car->engine_capacity_cc).' cc engine',
                $this->mentions(['engine', 'cc', 'capacity', 'displacement']) && strcasecmp($car->fuel_type, 'Electric') !== 0 => ' (its engine size is not listed)',
                default => '',
            };
        }

        if ($this->mentions(['transmission', 'gear', 'gearbox'])) {
            $facts[] = 'it has '.$this->article($car->transmission).' '.strtolower($car->transmission).' gearbox';
        }

        if ($this->mentions(['location', 'located', 'where is', 'which town', 'what town', 'which city', 'what city', 'which area', 'what area', 'where are they', 'where are these', 'where are those'])) {
            $facts[] = "it is in {$car->location}";
        }

        if ($this->mentions(['available', 'availability', 'still for sale', 'sold', 'be free', 'free again', 'back on sale'])) {
            $facts[] = 'it is still for sale';
        }

        if ($this->mentions(['body type'])) {
            $facts[] = 'it is '.$this->article($this->bodyName($car)).' '.$this->bodyName($car);
        }

        if ($this->mentions(['seats', 'seater']) && ($seats = $this->seatsOf($car))) {
            $facts[] = "it has {$seats} seats";
        }

        if ($this->mentions(['features', 'feature', 'equipment', 'specs', 'spec', 'specifications'])) {
            $facts[] = empty($car->features) ? 'no features are listed for it' : 'its features include '.implode(', ', (array) $car->features);
        }

        return $facts;
    }

    /** What a car's description or features say about a detail, such as "1st registered owner with full service records." */
    private function descriptionAbout(Vehicle $car, string $detail): ?string
    {
        $pattern = [
            'number of owners' => '/\b(?:owners?|1st owner|first owner|one owner|single owner)\b/i',
            'accident history' => '/\b(?:accident\w*|crash\w*)\b/i',
            'service history' => '/\b(?:service[ds]?|servicing|records|aftercare|maintenance)\b/i',
            'airbag details' => '/\bairbags?\b/i',
            'A/C details' => '/\b(?:a\/c|air ?con\w*|climate control)\b/i',
            'colour' => '/\b(?:colou?r|paint)\b/i',
            'battery condition' => '/\bbattery\b/i',
            'registration status' => '/\b(?:registered|unregistered|recondition\w*|brand new)\b/i',
            'number of keys' => '/\bkeys?\b/i',
            'tyre condition' => '/\b(?:tyres?|tires?)\b/i',
            'fuel economy' => '/\b(?:fuel (?:efficien\w*|economy|consumption)|km\/l|kmpl)\b/i',
            'sound system' => '/\b(?:sound system|speakers?|audio)\b/i',
            'driving range' => '/\b(?:range|on a (?:full )?charge)\b/i',
            'charging time' => '/\bcharg\w*\b/i',
            'insurance' => '/\binsur\w*\b/i',
            'towing capacity' => '/\btow\w*\b/i',
        ][$detail] ?? null;

        if ($pattern === null) {
            return null;
        }

        foreach (preg_split('/(?<=[.!?])\s+/', trim((string) $car->description)) ?: [] as $sentence) {
            if ($sentence !== '' && preg_match($pattern, $sentence)) {
                return 'the listing says: "'.Str::limit(trim($sentence), 220).'"';
            }
        }

        foreach ((array) $car->features as $feature) {
            if (preg_match($pattern, (string) $feature)) {
                return "its listed features include {$feature}; for more detail, ask our team on ".config('showroom.hotline').'.';
            }
        }

        return null;
    }

    /**
     * Details asked about that the listing does not hold, such as the number of owners.
     *
     * @return array<int, string>
     */
    private function unknownAsked(?Vehicle $car = null): array
    {
        $unknown = $this->valuesMentioned(self::UNKNOWN_DETAILS);

        // "Range?" on its own means the battery range; "price range" does not.
        if ($this->matches("/^(?:the\\s+|its\\s+|what'?s\\s+the\\s+|whats\\s+the\\s+|and\\s+)?range\\b/")) {
            $unknown[] = 'driving range';
        }

        if ($car && $this->mentions(['seats', 'seater']) && ! $this->seatsOf($car)) {
            $unknown[] = 'number of seats';
        }

        return array_values(array_unique($unknown));
    }

    /**
     * Answers several cars in context at once, as in "mileage?" after a list.
     *
     * @return array{0: string, 1?: Collection<int, Vehicle>}
     */
    private function contextDetailReply(): array
    {
        $available = $this->context->where('status', 'Available')->values();

        if ($available->isEmpty()) {
            return $this->soldReply($this->context->first());
        }

        $notes = $this->statusNotes($this->context);

        if ($available->count() === 1) {
            $answer = $this->detailReply($available->first());
            $answer[0] = "{$notes} {$answer[0]}";

            return $answer;
        }

        $someSeatsKnown = $available->contains(fn (Vehicle $car): bool => $this->seatsOf($car) !== null);

        $lines = $available->map(function (Vehicle $car) use ($someSeatsKnown): ?string {
            $facts = $this->detailFacts($car);

            // "Seats?" about several cars: say which listings don't give the number.
            if ($someSeatsKnown && $this->mentions(['seats', 'seater']) && $this->seatsOf($car) === null) {
                $facts[] = "its listing doesn't say how many seats it has";
            }

            return $facts === [] ? null : "The {$car->title}: ".implode(', ', $facts).'.';
        })->filter();

        if ($lines->isNotEmpty()) {
            return ["{$notes} ".$lines->implode(' '), $available];
        }

        if ($unknown = $this->unknownAsked()) {
            return [
                "These listings don't include the ".$this->listOf($unknown).', so I can\'t confirm that. Our team can: call '.config('showroom.hotline').' or send an inquiry from the car page.',
                $available,
            ];
        }

        return $this->askWhichCar('Which car do you mean?');
    }

    /**
     * Answers "is it automatic?" or "does it have a sunroof?" about the cars being discussed.
     *
     * @param  Collection<int, Vehicle>  $cars
     * @return array{0: string, 1: Collection<int, Vehicle>}|null
     */
    private function yesNoReply(Collection $cars, bool $byName = false): ?array
    {
        if ($cars->isEmpty()) {
            return null;
        }

        $available = $cars->where('status', 'Available')->values();

        if ($available->isEmpty()) {
            return $this->attributesAsked() ? $this->soldReply($cars->first()) : null;
        }

        $answers = $available->map(fn (Vehicle $car): array => [$car, $this->attributeAnswer($car)])
            ->filter(fn (array $pair): bool => $pair[1] !== null);

        if ($answers->isEmpty()) {
            return null;
        }

        $reply = $answers->count() === 1 && $available->count() === 1 && ! $byName
            ? $answers->first()[1]
            : $answers->map(fn (array $pair): string => "The {$pair[0]->title}: ".lcfirst($pair[1]))->implode(' ');

        return [$this->statusNotes($cars).' '.$reply, $available];
    }

    private function attributesAsked(): bool
    {
        return $this->valuesMentioned(self::TRANSMISSIONS) !== [] || $this->fuelsMentioned() !== []
            || $this->valuesMentioned(self::BODY_TYPES) !== [] || $this->locationFilter() !== null || $this->budget() !== null
            || $this->yearFilter() !== null || $this->seatsAsked() !== null || $this->featuresAsked() !== [] || $this->featureQuestion() !== null;
    }

    private function attributeAnswer(Vehicle $car): ?string
    {
        $answers = [];
        $either = $this->matches('/\b(?:manual|automatic|auto|petrol|diesel|hybrid|electric)\s+or\s+(?:manual|automatic|auto|petrol|diesel|hybrid|electric)\b/');

        $gearboxes = array_values(array_unique($this->valuesMentioned(self::TRANSMISSIONS)));

        if ($gearboxes !== []) {
            $gearbox = strtolower($car->transmission);
            $answers[] = match (true) {
                $either || count($gearboxes) > 1 => 'it has '.$this->article($gearbox)." {$gearbox} gearbox",
                $this->same($gearboxes[0], $car->transmission) => "yes, it is {$gearbox}",
                default => 'no, it has '.$this->article($gearbox)." {$gearbox} gearbox",
            };
        }

        $fuels = $this->fuelsMentioned();

        if ($fuels !== []) {
            $answers[] = match (true) {
                $either || count($fuels) > 1 => $this->fuelPhrase($car),
                $this->same($fuels[0], $car->fuel_type) => 'yes, '.$this->fuelPhrase($car),
                default => 'no, '.$this->fuelPhrase($car),
            };
        }

        $bodies = array_values(array_unique($this->valuesMentioned(self::BODY_TYPES)));

        if ($bodies !== []) {
            $isBody = collect($bodies)->contains(fn (string $body): bool => $this->same($body, $car->body_type));
            $answers[] = ($isBody ? 'yes' : 'no').', it is '.$this->article($this->bodyName($car)).' '.$this->bodyName($car);
        }

        if ($location = $this->locationFilter()) {
            $answers[] = (($location['test'])($car) ? 'yes' : 'no').", it is in {$car->location}";
        }

        if ($budget = $this->budget()) {
            $fits = ($budget['min'] === null || $car->price >= $budget['min']) && ($budget['max'] === null || $car->price <= $budget['max']);
            $answers[] = ($fits ? 'yes' : 'no').", it costs {$this->price($car)}";
        }

        if ($year = $this->yearFilter()) {
            $answers[] = (($year['test'])($car) ? 'yes' : 'no').", it is a {$car->manufacture_year} model";
        }

        if ($seatsWanted = $this->seatsAsked()) {
            $seats = $this->seatsOf($car);
            $answers[] = $seats === null
                ? "its listing doesn't say how many seats it has"
                : ($seats >= $seatsWanted ? 'yes' : 'no').", it has {$seats} seats";
        }

        $features = $this->featuresAsked();

        if ($features === [] && $answers === [] && ($phrase = $this->featureQuestion())) {
            $features = [$phrase => [$phrase]];
        }

        foreach ($features as $label => $phrases) {
            $found = $this->hasFeature($car, $phrases);
            $inTitle = collect($phrases)->contains(fn (string $phrase): bool => (bool) preg_match('/\b'.preg_quote($phrase, '/').'\b/i', (string) $car->title));
            $answers[] = match (true) {
                $found !== null => "yes, its listed features include {$found}",
                $inTitle => "yes, it is listed as the {$car->title}",
                default => "its listing doesn't mention ".(preg_match('/[^s]s$/', $label) ? '' : $this->article($label).' ')."{$label}; our team can confirm it on ".config('showroom.hotline'),
            };
        }

        return $answers === [] ? null : ucfirst(implode('; ', $answers)).'.';
    }

    private function isAttributeQuestion(): bool
    {
        return $this->matches("/^(?:is|does|has|have|can|will|are|do)\s+(?:it|its|this|that|this one|that one|this car|that car|the car|they|these|those|both|either|any|all|none|the \w+(?:\s\w+)?)\b/")
            || $this->matches('/^(?:manual|automatic|auto|petrol|diesel|hybrid|electric)\s+or\s+(?:manual|automatic|auto|petrol|diesel|hybrid|electric)\b/');
    }

    /**
     * Answers "is it worth it?" or "is it a good deal?" with the price of similar cars, without judging for the customer.
     *
     * @return array{0: string, 1?: Collection<int, Vehicle>}|null
     */
    private function valueOpinion(Vehicle $car): ?array
    {
        if (! $this->matches('/\bworth (?:it|the (?:price|money)|buying|getting|that|so much|this much)\b|\bworth\s+(?:rs\.?\s*|lkr\s*)?\d|\bgood (?:deal|price|buy|value|bargain|investment)\b|\bfair (?:price|deal)\b|\bover[\s-]?priced\b|\bvalue for money\b|\brip[\s-]?off\b|\btoo (?:expensive|pricey|costly)\b|\bprice (?:is )?(?:fair|reasonable|ok|okay|good)\b/')) {
            return null;
        }

        if ($car->status !== 'Available') {
            return $this->soldReply($car);
        }

        $similar = $this->similarTo($car)->take(2);
        $compare = $similar->isNotEmpty()
            ? ' For comparison, '.$this->listOf($similar->map(fn (Vehicle $other): string => "the {$other->title} costs {$this->price($other)}")->all(), 'and').'.'
            : '';

        return [
            "The {$car->title} costs {$this->price($car)}. Whether it is worth it depends on its condition and history as much as its price, so I can't judge that for you.{$compare} "
            .'Book a viewing or an independent inspection from the car page, and ask our sales team on '.config('showroom.hotline').' about the final price.',
            collect([$car])->merge($similar->all()),
        ];
    }

    /** "Sunroof?" or "automatic?" on its own, about the one car on screen. */
    private function isBareAttributeQuestion(): bool
    {
        // "And in Gampaha?" or "under 100?" asks for other cars, so only a gearbox, fuel, seats or a feature counts.
        return $this->context->count() === 1
            && $this->matches('/^[a-z0-9 \/+-]{2,25}\?+$/')
            && ! $this->matches('/^(?:and|also|or|but|what|how|in|at|from|under|over|below|above)\b/')
            && str_word_count($this->text) <= 3
            && ! $this->mentions(['any', 'anything', 'something', 'else', 'another', 'show', 'car', 'cars', 'with', 'find', 'other', 'others', 'more', 'cheaper', 'only', 'one', 'ones'])
            && ($this->valuesMentioned(self::TRANSMISSIONS) !== [] || $this->fuelsMentioned() !== [] || $this->seatsAsked() !== null || $this->featuresAsked() !== []);
    }

    /**
     * Answers "is 88,000 km a lot for it?" with the car's mileage per year.
     *
     * @return array{0: string, 1?: Collection<int, Vehicle>}|null
     */
    private function mileageOpinion(Vehicle $car): ?array
    {
        if (! $this->matches("/\b(?:is|isn'?t|are|think|reckon)\b/")
            || ! $this->matches('/\b(?:a lot|lots|too (?:much|many|high)|high|ok(?:ay)?|good|bad|normal|fine|reasonable|acceptable|low|excessive|average|alright|decent)\b/')
            || $this->mentions(['cars', 'show', 'any', 'find', 'others', 'options', 'price', 'cost', 'costs', 'lakhs'])
            // "Good mileage" often means fuel economy.
            || $this->matches('/\b(?:fuel|economy|consumption|kmpl|per lit\w*|km\/l|gives?|giving|on mileage)\b/')) {
            return null;
        }

        $saysMileage = $this->mentions(['mileage', 'km', 'kms', 'kilometers', 'kilometres', 'odometer', 'meter reading', 'meter']);
        preg_match_all('/\b(\d{1,3}(?:,\d{3})+|\d+)\s*(k\b)?/', $this->text, $numbers, PREG_SET_ORDER);
        $saysItsMileage = collect($numbers)->contains(fn (array $number): bool => abs((float) str_replace(',', '', $number[1]) * (($number[2] ?? '') !== '' ? 1000 : 1) - $car->mileage) <= max(1000, $car->mileage * 0.05));

        if (! $saysMileage && ! $saysItsMileage) {
            return null;
        }

        if ($car->status !== 'Available') {
            return $this->soldReply($car);
        }

        $years = max(1, (int) now(config('showroom.timezone'))->year - (int) $car->manufacture_year);
        $perYear = (int) round($car->mileage / $years, -2);
        $verdict = match (true) {
            $perYear < 10000 => 'on the low side',
            $perYear <= 15000 => 'about average',
            default => 'on the high side',
        };

        return [
            "The {$car->title} has done ".number_format($car->mileage)." km since it was made in {$car->manufacture_year}, about ".number_format($perYear).' km a year. '
            ."A common rule of thumb is 10,000 to 15,000 km a year, so that is {$verdict} for its age. How it was driven and serviced matters more, "
            .'so check its inspection report or ask our team on '.config('showroom.hotline').'. Open it below to see the photos, book a viewing or buy it online.',
            collect([$car]),
        ];
    }

    /** The thing asked about in "does it have a reverse camera?", when it is not a known detail. */
    private function featureQuestion(): ?string
    {
        // "Is it a turbo?" names something the listing may mention; "is it a good car?" does not.
        if (preg_match("/^(?:is|isn'?t)\\s+(?:it|this|that|this one|that one|the car|the \\w+)\\s+(?:a|an)\\s+([a-z0-9-]{3,20})\\s*\\?*$/", $this->text, $match)
            && ! in_array($match[1], ['good', 'bad', 'nice', 'great', 'decent', 'safe', 'reliable', 'new', 'used', 'old', 'car', 'real', 'genuine', 'scam', 'steal', 'bargain', 'deal', 'family', 'city', 'lemon', 'recond', 'reconditioned', 'problem'], true)) {
            return $match[1];
        }

        if (! preg_match('/\b(?:have|has|got|come with|comes with)\s+(?:an?\s+|the\s+|any\s+)?([a-z0-9\/ -]{2,30}?)\s*(?:[?.!]|$|\bor\b)/', $this->text, $match)) {
            return null;
        }

        $phrase = trim($match[1]);

        foreach ([...array_diff(self::DETAIL_WORDS, ['seats', 'seater']), ...array_keys(self::UNKNOWN_DETAILS)] as $word) {
            if (preg_match($this->phrasePattern([$word]), $phrase)) {
                return null;
            }
        }

        return $phrase;
    }

    /**
     * @return array{0: string, 1: Collection<int, Vehicle>}
     */
    private function soldReply(Vehicle $car): array
    {
        $similar = $this->similarTo($car);

        // Keep the car named as the subject, for "when will it be available?" next.
        if ($this->searchUsed === null && $this->namedCarsWanted()->contains('id', $car->id)) {
            $this->searchUsed = $this->text;
        }

        return [
            $this->statusSorry($car).($similar->isNotEmpty() ? ' Here are similar cars still for sale:' : ' Ask me for another car and I will find one for you.'),
            $similar,
        ];
    }

    /** The sold or reserved car the customer named last, so "when will it be available?" still means it. */
    private function unavailableSubject(): ?Vehicle
    {
        $steps = $this->earlierSearchSteps();

        if ($steps === []) {
            return null;
        }

        $message = $this->text;
        $this->text = (string) end($steps);
        $named = $this->namedCarsWanted();
        // "Mercedes" names the reserved Mercedes when no other Mercedes is for sale.
        $byBrand = $named->isEmpty() ? $this->onlyUnavailableAsked($this->searchFilters()) : null;
        $this->text = $message;

        if ($byBrand) {
            return $byBrand;
        }

        return $named->pluck('model')->unique()->count() === 1 && $named->first()->status !== 'Available' ? $named->first() : null;
    }

    private function statusSorry(Vehicle $car): string
    {
        return $car->status === 'Reserved'
            ? "Sorry, the {$car->title} is reserved for another customer at the moment. Call ".config('showroom.hotline').' to ask whether it comes back on sale.'
            : "Sorry, the {$car->title} has been sold.";
    }

    /**
     * @param  Collection<int, Vehicle>  $cars
     */
    private function statusNotes(Collection $cars): string
    {
        return $cars->where('status', '!=', 'Available')
            ->map(fn (Vehicle $car): string => $car->status === 'Reserved' ? "The {$car->title} is reserved for another customer." : "The {$car->title} has been sold.")
            ->implode(' ');
    }

    /**
     * @return Collection<int, Vehicle>
     */
    private function similarTo(Vehicle $car): Collection
    {
        $others = $this->stock()->reject(fn (Vehicle $other): bool => $other->id === $car->id);

        // "Similar but cheaper" or "similar but newer".
        $others = match (true) {
            $this->mentions(['cheaper', 'less expensive', 'lower price', 'more affordable']) => $others->filter(fn (Vehicle $other): bool => $other->price < $car->price),
            $this->mentions(['newer', 'more recent']) => $others->filter(fn (Vehicle $other): bool => $other->manufacture_year > $car->manufacture_year),
            $this->mentions(['lower mileage', 'less mileage']) => $others->filter(fn (Vehicle $other): bool => $other->mileage < $car->mileage),
            $this->mentions(['same price', 'similar price', 'same budget', 'around the same', 'same range', 'price range']) => $others->filter(fn (Vehicle $other): bool => abs($other->price - $car->price) <= $car->price * 0.25),
            default => $others,
        };

        // A similar price and the same body type count for more than the same fuel.
        $similarPrice = fn (Vehicle $other): bool => $car->price > 0 && $other->price >= $car->price * 0.6 && $other->price <= $car->price * 1.6;
        $likeness = fn (Vehicle $other): int => ($similarPrice($other) ? 2 : 0)
            + ($this->same($other->body_type, $car->body_type) ? 2 : 0)
            + ($this->same($other->fuel_type, $car->fuel_type) ? 1 : 0);
        $similar = $others->filter(fn (Vehicle $other): bool => $likeness($other) > 0)
            ->sort(fn (Vehicle $a, Vehicle $b): int => [$likeness($b), abs($a->price - $car->price)] <=> [$likeness($a), abs($b->price - $car->price)])
            ->take(self::MAX_RESULTS)
            ->values();

        return $similar->isNotEmpty() ? $similar : $others->take(2)->values();
    }

    private function wantsSimilar(): bool
    {
        return $this->budget() === null
            && $this->matches('/\b(?:similar|alternatives?|(?:cars?|something|anything|others?|ones?) like (?:this|that|it|these|those|the \w+))\b/');
    }

    /**
     * @return array{0: string, 1: Collection<int, Vehicle>}
     */
    private function similarReply(Vehicle $base): array
    {
        if ($base->status !== 'Available') {
            return $this->soldReply($base);
        }

        $similar = $this->similarTo($base);

        return $similar->isEmpty()
            ? ["I couldn't find another car like the {$base->title} that fits. Tell me your budget or the kind of car you need and I'll look again."]
            : ["Here are cars similar to the {$base->title}:", $similar];
    }

    /** "What's left?" after narrowing a search shows what still fits. */
    private function asksForResultsAgain(): bool
    {
        return $this->matches("/^(?:so\\s+|ok(?:ay)?\\s+|and\\s+|then\\s+)?(?:(?:what'?s|whats|what is|what are)\\s+(?:left|remaining|still there)|show (?:me )?(?:them|those|the results|the list|what'?s left) again|(?:the\\s+)?remaining(?:\\s+(?:ones|cars))?)\\b/");
    }

    private function wantsMore(): bool
    {
        return ! $this->hasSearchCriteria() && $this->matches(
            '/^(?:(?:can you |could you |please )?show (?:me )?(?:some )?(?:more|others|other ones|the rest|other cars|other options|more cars)|more|any more|anymore|'
            .'more (?:please|cars|options)|next|others|other (?:ones|options|cars)|what else(?: do you have| is there| have you got)?|anything else|what other cars(?: do you have)?)\b/'
        );
    }

    /**
     * More cars like the ones just shown, as in "show me more" after a list of Toyotas.
     *
     * @return array{0: string, 1?: Collection<int, Vehicle>}
     */
    private function moreReply(): array
    {
        if ($this->earlierSearchSteps() !== []) {
            return $this->moreFromSearch();
        }

        $basis = $this->list->isNotEmpty() ? $this->list : $this->context;
        $shown = $basis->merge($this->context)->pluck('id')->unique()->all();
        $common = [];

        if ($basis->count() >= 2) {
            foreach (['fuel_type', 'brand', 'body_type'] as $attribute) {
                $values = $basis->pluck($attribute)->unique();

                if ($values->count() === 1) {
                    $common[$attribute] = (string) $values->first();
                }
            }
        }

        $rest = $this->stock()->reject(fn (Vehicle $car): bool => in_array($car->id, $shown, true))->values();
        $alike = $rest->filter(fn (Vehicle $car): bool => collect($common)->every(fn (string $value, string $attribute): bool => $this->same((string) $car->{$attribute}, $value)))->values();
        $kind = trim(implode(' ', [strtolower($common['fuel_type'] ?? ''), $common['brand'] ?? '', $common['body_type'] ?? '']));

        if ($common !== [] && $alike->isNotEmpty()) {
            return ["Here are more {$kind} cars:", $alike];
        }

        if ($rest->isEmpty()) {
            return ["That's everything we have in stock right now. Tell me your budget or the kind of car you need and I'll check again."];
        }

        return [$common !== [] ? "That's all the {$kind} cars we have. Here are other cars in stock:" : 'Here are more cars in stock:', $rest];
    }

    /**
     * The next cars that fit the latest search, three at a time.
     *
     * @return array{0: string, 1?: Collection<int, Vehicle>}
     */
    private function moreFromSearch(): array
    {
        $steps = $this->earlierSearchSteps();
        $pages = 1 + count(array_filter($this->previousSearches, fn (string $step): bool => $step === self::MORE_MARKER));
        ['filters' => $filters, 'sort' => $sort] = $this->effectiveChain($steps);
        $matches = $this->carsFitting($filters, $sort);
        $next = $matches->slice($pages * self::MAX_RESULTS, self::MAX_RESULTS)->values();
        $labels = $this->labelsOf($filters);
        $this->searchUsed = implode("\n", [...$steps, ...array_fill(0, $pages, self::MORE_MARKER)]);

        if ($next->isNotEmpty()) {
            $this->criteria = ['filters' => $filters, 'budget' => $filters['budget']['budget'] ?? null, 'sort' => $sort, 'first_id' => null];

            return [$filters === [] ? 'Here are more cars in stock:' : "Here are more cars that fit: {$labels}.", $next];
        }

        $shown = $matches->pluck('id')->merge($this->list->pluck('id'))->merge($this->context->pluck('id'))->all();
        $others = $this->stock()->reject(fn (Vehicle $car): bool => in_array($car->id, $shown, true));

        if ($filters === [] || $others->isEmpty()) {
            return ["That's every car we have that fits. Tell me your budget or the kind of car you need and I'll look again."];
        }

        [$closest, $score] = $this->closestCars($filters, $filters['budget']['budget'] ?? null, $shown);

        return [
            "That's every car we have that fits: {$labels}. ".($score > 0 ? "These are the closest others, which don't fit everything you asked for:" : 'Here are some other cars in stock:'),
            $closest,
        ];
    }

    /**
     * @param  Collection<int, Vehicle>  $named
     * @param  Collection<int, Vehicle>  $ordinalCars
     * @return array{0: string, 1: Collection<int, Vehicle>}|null
     */
    private function comparison(Collection $named, Collection $ordinalCars, ?Vehicle $pointerCar): ?array
    {
        $strong = $this->matches('/\b(?:compare|comparison|vs\.?|versus|difference|differences)\b/');
        $comparative = $this->matches('/\b(?:cheaper|dearer|pricier|more expensive|less expensive|better|lower|less|newer|older|higher|bigger|smaller|which (?:one|car|of (?:these|them|those|the two)|is|has|are)|hoda)\b/')
            || $this->matches('/\b(?:cheapest|priciest|dearest|most expensive|least expensive|newest|oldest|lowest|highest|least|most|biggest|smallest)\b.*\b(?:of (?:all )?(?:those|these|them|the (?:two|three|cars))|among (?:all )?(?:those|these|them)|out of (?:all )?(?:those|these|them))\b|\bwhich of (?:all )?(?:those|these|them)\b/');

        if (! $strong && ! $comparative) {
            return null;
        }

        // "Which one is better for a family of 6?" is about the cars on screen, even with a purpose in it.
        // "Which one is manual?" still picks from the cars on screen by searching.
        $aboutShown = $this->matches('/\bwhich (?:one|of (?:these|them|those|the two|both)|is)\b|\b(?:of|between) (?:these|them|those|the two)\b/')
            && $this->matches('/\b(?:better|best|suits?|suited|suitable|ideal|recommend|prefer|good for)\b|\bfor\s+(?:a\s+|my\s+|the\s+)?(?:family|families|kids|children|city|town|off[\s-]?road\w*|rough roads?|long (?:trips|drives|distances?)|hills?|hill country|plantation)\b/');

        if (! $strong && $named->isEmpty() && $ordinalCars->count() < 2 && $this->hasSearchCriteria() && ! $aboutShown) {
            return null;
        }

        // "Cheaper than that" asks for other cars.
        if (! $strong && $named->isEmpty() && $this->matches('/\b(?:cheaper|less expensive|newer|bigger|smaller|lower mileage)\s+than\s+(?:that|this|it|these|those|them)\b/')) {
            return null;
        }

        // "Lower mileage cars" asks for a search, not about the cars on screen.
        if (! $strong && $named->isEmpty() && $this->mentions(['cars', 'vehicles', 'show me', 'any', 'anything', 'something', 'options', 'alternatives', 'others']) && ! $this->matches('/\b(?:which|than|them|these|those|both|either)\b/')) {
            return null;
        }

        // "Cheaper?" or "even cheaper" on its own asks for other cars, not a comparison.
        if (! $strong && $named->isEmpty() && $ordinalCars->count() < 2 && ! $this->matches('/\b(?:which|than|them|these|those|both|either|between|of the two|is it|is this|is that)\b/')) {
            return null;
        }

        if ($ordinalCars->count() >= 2) {
            $cars = $ordinalCars;
        } else {
            $anchor = $named->first() ?? $pointerCar;
            $otherBrands = array_diff($this->brandsMentioned(), $named->pluck('brand')->all());
            $brandCars = $this->stock()
                ->filter(fn (Vehicle $car): bool => collect($otherBrands)->contains(fn (string $brand): bool => $this->same($brand, $car->brand)))
                ->sortBy(fn (Vehicle $car): float => $anchor ? abs($car->price - $anchor->price) : $car->price);
            $cars = collect($named->all())->merge($brandCars->all());

            if ($pointerCar && $cars->unique('id')->count() < 2) {
                $cars = collect([$pointerCar])->merge($cars->all());
            }

            // "Compare with the Aqua" compares it with the car on screen.
            if ($cars->unique('id')->count() < 2) {
                $onScreen = $named->isNotEmpty() && $this->context->isNotEmpty() ? $this->context : ($this->list->isNotEmpty() ? $this->list : $this->context);
                $cars = collect($cars->all())->merge($onScreen->all());
            }
        }

        $cars = $cars->unique('id')->values();

        // "Compare them" with only one car on screen: ask what to compare it with.
        if ($cars->count() < 2 && $strong && $named->isEmpty() && $this->brandsMentioned() === [] && str_word_count($this->text) <= 6) {
            return $cars->isEmpty()
                ? ['Which cars would you like to compare? Tell me their names, like "compare the Aqua and the Fit".', collect()]
                : ["I only have the {$cars->first()->title} in front of me. Which car would you like to compare it with? Tell me its name, like \"compare it with the Aqua\".", $cars];
        }

        if ($cars->count() < 2) {
            return null;
        }

        $notes = $this->statusNotes($cars);
        $available = $cars->where('status', 'Available')->take(self::MAX_RESULTS)->values();

        if ($available->isEmpty()) {
            return $this->soldReply($cars->first());
        }

        if ($available->count() === 1) {
            $car = $available->first();

            return ["{$notes} The {$car->title} is still for sale: {$this->summary($car)}.", $available];
        }

        $lines = $available->map(fn (Vehicle $car): string => "{$car->title}: {$this->summary($car)}")->implode('. ');

        return ["{$notes} Here is how they compare. {$lines}. {$this->comparisonVerdict($available)}", $available];
    }

    /**
     * @param  Collection<int, Vehicle>  $cars
     */
    private function comparisonVerdict(Collection $cars): string
    {
        if ($this->matches('/\b(?:maintain\w*|maintenance|upkeep|running costs?|service costs?|servicing costs?|cost to run|cheaper to run|insurance costs?)\b/')) {
            return "The listings don't include running or maintenance costs, so I can't compare them. Our team can advise on ".config('showroom.hotline').'.';
        }

        if ($this->matches('/\b(?:off[\s-]?road\w*|4wd|4x4|awd|four wheel drive|rough roads?|hill country|mud|plantation|estate)\b/')) {
            $fourWheelDrive = $cars->filter(fn (Vehicle $car): bool => $this->hasFeature($car, ['4wd', '4x4', 'awd', 'four wheel drive', 'all wheel drive']) !== null)->values();

            return match (true) {
                $fourWheelDrive->isEmpty() => "None of these lists 4WD, so for rough roads I'd look at our 4WD cars instead.",
                $fourWheelDrive->count() === $cars->count() => ($cars->count() === 2 ? 'Both have' : 'All of them have').' 4WD, so '.($cars->count() === 2 ? 'either' : 'any of them').' suits rough roads.',
                default => 'For rough roads, '.$this->listOf($fourWheelDrive->map(fn (Vehicle $car): string => "the {$car->title}")->all(), 'and').($fourWheelDrive->count() === 1 ? ' is the one with 4WD.' : ' have 4WD.'),
            };
        }

        if ($this->mentions(['family', 'families', 'kids', 'children', 'people', 'passengers', 'room', 'space', 'roomy', 'spacious', 'more seats', 'most seats', '7 seater', '8 seater', 'seven seater'])) {
            $size = ['MPV' => 5, 'Van' => 5, 'SUV' => 4, 'Wagon' => 3, 'Pickup' => 2, 'Sedan' => 2, 'Hatchback' => 1];
            $seatCounts = $cars->map(fn (Vehicle $car): ?int => $this->seatsOf($car));

            // "Which one for a family of 7?" with two 7-seaters: both fit.
            if ($seatCounts->filter()->count() === $cars->count() && $seatCounts->unique()->count() === 1) {
                return ($cars->count() === 2 ? 'Both have ' : 'All of them have ').$seatCounts->first().' seats, so '.($cars->count() === 2 ? 'either' : 'any of them').' has room for a family.';
            }

            $roomiest = $cars->sortByDesc(fn (Vehicle $car): int => ($this->seatsOf($car) ?? 0) * 10 + ($size[$car->body_type] ?? 0))->first();
            $seats = $this->seatsOf($roomiest);

            return "For a family, the {$roomiest->title} has the most room".($seats ? ", with {$seats} seats" : ' ('.$this->article($this->bodyName($roomiest)).' '.$this->bodyName($roomiest).')').'.';
        }

        if ($this->mentions(['on fuel', 'fuel economy', 'fuel efficient', 'fuel efficiency', 'economical', 'consumption', 'saves fuel', 'better mileage per litre', 'km per litre'])) {
            $engines = $cars->filter(fn (Vehicle $car): bool => (bool) $car->engine_capacity_cc)
                ->map(fn (Vehicle $car): string => "the {$car->model} has a ".number_format($car->engine_capacity_cc).' cc '.strtolower($car->fuel_type).' engine')
                ->implode(', ');

            return "The listings don't include fuel economy figures, so I can't say which uses less fuel.".($engines !== '' ? ' For reference, '.$engines.'.' : '')
                .' Our team can advise on '.config('showroom.hotline').'.';
        }

        if ($this->mentions([...self::MILEAGE_WORDS, 'lower mileage', 'less mileage'])) {
            if ($this->mentions(['higher', 'highest', 'more', 'most'])) {
                $highest = $cars->sortByDesc('mileage')->first();

                return "The {$highest->title} has the highest mileage, at ".number_format($highest->mileage).' km.';
            }

            $lowest = $cars->sortBy('mileage')->first();

            return "The {$lowest->title} has the lowest mileage, at ".number_format($lowest->mileage).' km.';
        }

        if ($this->mentions(['most expensive', 'priciest', 'dearest', 'pricier', 'dearer', 'more expensive', 'highest price', 'costliest'])) {
            $dearest = $cars->sortByDesc('price')->first();

            return "The {$dearest->title} is the most expensive, at {$this->price($dearest)}.";
        }

        if ($this->mentions(['older', 'oldest'])) {
            $oldest = $cars->sortBy('manufacture_year')->first();

            return "The {$oldest->title} is the oldest, a {$oldest->manufacture_year} model.";
        }

        if ($this->mentions(['newer', 'newest', 'year', 'age', 'new'])) {
            $newest = $cars->sortByDesc('manufacture_year')->first();

            return "The {$newest->title} is the newest, a {$newest->manufacture_year} model.";
        }

        if ($this->mentions(['engine', 'cc', 'bigger engine', 'power', 'powerful'])) {
            $biggest = $cars->sortByDesc(fn (Vehicle $car): int => (int) $car->engine_capacity_cc)->first();

            return $biggest->engine_capacity_cc ? "The {$biggest->title} has the biggest engine, at ".number_format($biggest->engine_capacity_cc).' cc.' : '';
        }

        $sorted = $cars->sortBy('price')->values();
        $parts = ["The {$sorted[0]->title} is the cheapest at {$this->price($sorted[0])}"];

        for ($index = 1; $index < $sorted->count(); $index++) {
            $parts[] = "the {$sorted[$index]->title} costs LKR ".$this->lakhs($sorted[$index]->price - $sorted[$index - 1]->price)
                ." lakhs more than the {$sorted[$index - 1]->model}";
        }

        return implode('; ', $parts).'.';
    }

    /**
     * @return array{0: string, 1?: Collection<int, Vehicle>}
     */
    private function outOfRangeReply(): array
    {
        $shown = $this->list->where('status', 'Available')->values();

        if ($shown->isEmpty()) {
            return ["I can't see that list any more. Ask me to show you cars again, or tell me the car's name."];
        }

        return [
            'I only showed you '.$shown->count().' '.($shown->count() === 1 ? 'car' : 'cars').': '
            .$shown->pluck('title')->implode(', ').'. Which one do you mean?',
            $shown,
        ];
    }

    /**
     * @return array{0: string, 1: Collection<int, Vehicle>}
     */
    private function askWhichCar(string $question): array
    {
        $options = $this->context->where('status', 'Available')->values();

        return [
            "{$question} Tell me its name (for example \"{$options->first()?->model}\") or say \"the first one\" or \"the second one\".",
            $options,
        ];
    }

    /**
     * @return array{0: string, 1?: Collection<int, Vehicle>}|null
     */
    private function siteInfo(): ?array
    {
        $address = config('showroom.address');
        $hours = config('showroom.hours');
        $hotline = config('showroom.hotline');

        if ($this->mentions(['deliver', 'delivery', 'deliveries', 'home delivery', 'ship it', 'transport it', 'bring it to', 'send it to', 'send the car'])) {
            $place = $this->locationFilter()['place'] ?? null;

            return ["I can't arrange delivery here. Ask our sales team on {$hotline}: they will tell you whether the car can be delivered".($place ? " to {$place}" : '').' and what it costs.'];
        }

        if ($this->mentions(['phone', 'phone number', 'contact number', 'your number', 'call', 'call you', 'hotline', 'whatsapp', 'email', 'e-mail', 'mail', 'contact', 'contact you', 'contact details', 'reach you'])) {
            return ['Call us on '.config('showroom.phone').", or call or WhatsApp our hotline on {$hotline}. "
                .'Email '.config('showroom.sales_email').' for sales or '.config('showroom.inspections_email').' for inspections. '
                .'You can also send a message from the contact page.'];
        }

        $holidayWords = ['poya', 'poya day', 'poya days', 'holiday', 'holidays', 'public holiday', 'vesak', 'christmas', 'new year', 'avurudu'];
        $asksHours = $this->matches('/\b(?:hours?|opening|open(?:ed)? (?:on|today|tomorrow|now|at|during|sunday|saturday|monday|weekends?|holidays?|poya)|are you open|r u open|open (?:till|until)|closing|close[sd]? (?:on|at|today|time)|what time|timings?)\b/')
            || $this->matches("/\\b(?:come|visit|drop by|drop in|pop in|be there|come over|come in)\\b[^.?!]*\\b(?:\\d{1,2}(?::\\d{2})?\\s*(?:am|pm)|\\d{1,2}\\s*o'?clock|tonight|this evening|in the evening|at night)\\b/")
            || ($this->mentions($holidayWords) && $this->matches('/\b(?:open|close[sd]?|closing|come|visit|enna)\b/'))
            || $this->asksAboutVisitTime();

        // "Where are they located?" asks about the cars on screen.
        $aboutCars = $this->context->isNotEmpty() && $this->matches('/\b(?:they|these|those|them|it|its|the cars?)\b/') && ! $this->mentions(['showroom', 'automart', 'you', 'your']);

        $directions = $this->matches('/\b(?:how (?:do|can|to|should) (?:i |we )?(?:get|go|come|reach)|get there|directions|route|which bus|by bus|by train)\b/');

        if (! $aboutCars && ! ($asksHours && ! $this->locationFilter()) && ($directions || $this->mentions(['showroom', 'showrooms', 'address', 'located', 'where are you', 'where is automart', 'branch', 'branches', 'find you', 'visit you']))) {
            if ($directions && ! $this->mentions(['showroom in', 'branch in'])) {
                return ["Our showroom is at {$address}, open {$hours}. For directions, call ".config('showroom.phone')." or {$hotline}."];
            }

            $location = $this->locationFilter();

            if ($location && ! str_contains(mb_strtolower($address), mb_strtolower($location['place']))) {
                $there = $this->stock()->filter($location['test'])->values();

                return [
                    "We don't have a showroom in {$location['place']}. Our only showroom is at {$address}, open {$hours}."
                    .($there->isNotEmpty() ? ' We do have '.$this->carCount($there->count())." for sale kept in {$location['place']}:" : ''),
                    $there,
                ];
            }

            return ["Our showroom is at {$address}, open {$hours}. Some cars are kept in other towns, and each listing shows where its car is."];
        }

        if ($asksHours) {
            $holiday = $this->mentions($holidayWords)
                ? ' On poya days and public holidays the hours may change, so please call '.config('showroom.phone').' before you come.'
                : '';
            $car = $this->context->count() === 1 ? $this->context->first() : null;
            $elsewhere = $car && $car->status === 'Available' ? $this->keptElsewhereNote($car) : '';

            $visit = $this->visitTimeAnswer();

            return [$visit !== null ? "{$visit} Our showroom is at {$address}.{$holiday}{$elsewhere}" : "Our showroom at {$address} is open {$hours}.{$holiday}{$elsewhere}"];
        }

        if ($this->matches('/\b(?:motor\s?bikes?|motorcycles?|scooters?|scooty|three[\s-]wheelers?|tuk[\s-]?tuks?|lorr(?:y|ies)|buses|bus|tractors?|boats?)\b/') && $this->matches('/\b(?:sell|have|got|any|do you|do u|buy|looking for|want|need)\b/') && ! $this->matches('/\btow\w*\b/')) {
            return ['AutoMart sells cars, SUVs, vans and pickups only. Tell me what kind of car you need and I will find one for you.'];
        }

        if ($this->mentions(['parking', 'car park', 'park my car', 'park there'])) {
            return ["I don't have the parking details for our showroom at {$address}. Call ".config('showroom.phone')." or {$hotline} and the team will tell you."];
        }

        if ($this->mentions(['inspection', 'inspections', 'inspect', 'inspected', 'checks', 'checked', 'condition report', 'history report', 'flood'])) {
            return ['Every AutoMart car goes through a multi-point inspection covering the body, verified mileage, mechanical systems and, '
                .'for hybrids, battery health. You can also book a private viewing or a third-party inspection from any car page, '
                .'or email '.config('showroom.inspections_email').'.'];
        }

        if ($this->mentions(['warranty', 'warranties', 'guarantee'])) {
            return ["Whether a car comes with a warranty, and what it covers, depends on the car. Open the car you like and send an inquiry, or call {$hotline}, "
                .'and the team will tell you.'];
        }

        // "Registration number?" about the car on screen isn't about papers in general.
        if (! ($this->context->isNotEmpty() && $this->unknownAsked() !== []) && $this->mentions(['document', 'documents', 'documentation', 'papers', 'rmv', 'transfer', 'registration', 'ownership', 'cr book'])) {
            return ['AutoMart helps with the RMV ownership transfer and checks the registration papers. For a specific car, '
                .'the team will tell you exactly which documents are needed.'];
        }

        if ($this->context->isEmpty() && ! $this->hasSearchCriteria() && $this->mentions(['discount', 'discounts', 'offer', 'offers', 'negotiable', 'negotiate', 'bargain', 'best price', 'last price', 'final price', 'lower the price', 'reduce the price', 'cheaper price', 'special price'])) {
            return ["Prices are set for each car. For an offer or the final price on a car you like, talk to our sales team on {$hotline} or email "
                .config('showroom.sales_email').'.'];
        }

        if ($this->mentions(['recondition', 'reconditioned', 'recond', 'unregistered', 'registered', 'brand new', 'imported', 'import', 'imports', 'locally used', 'local', 'source', 'sourced', 'come from'])) {
            return ["Each listing's description has what we know about the car. Whether a car is reconditioned (imported and unregistered) "
                ."or locally used isn't in my data, so ask our sales team on {$hotline} and they will confirm it."];
        }

        if ($this->matches('/^(?:help|what can you do|how can you help(?: me)?|what do you do|who are you|what are you)[\s?!.]*$/')) {
            return [$this->help()];
        }

        return null;
    }

    /** "The Hilux is kept in Galle, so call to arrange a viewing there" for a car kept away from the showroom. */
    private function keptElsewhereNote(?Vehicle $car, bool $byName = true): string
    {
        $showroomArea = mb_strtolower(trim((string) Str::afterLast(config('showroom.address'), ',')));

        return $car && ! str_contains(mb_strtolower((string) $car->location), $showroomArea)
            ? ' '.($byName ? "The {$car->title}" : 'It')." is kept in {$car->location}, so call ".config('showroom.hotline').' to arrange a viewing there.'
            : '';
    }

    /** "After 2", "half past 8", "lunch time" or the Sinhala "9ta": a time of day without am or pm. */
    private const LOOSE_TIME = '(?:(?:after|before|at|by|like|around|about)\\s+\\d{1,2}(?:[:.][0-5]\\d)?(?![\\d.,])(?!\\s*(?:lakhs?|lacs?|l\\b|m\\b|mn|million|cr\\b|crores?|km|kms|k\\b|cc|years?|yrs?|months?|seats?|seaters?|people|doors?|%|cars?|of))|half past \\d{1,2}|quarter (?:past|to) \\d{1,2}|\\d{1,2}\\s*ta\\b|lunch\\s?time|early (?:in the )?morning)';

    /**
     * "And Sunday?", "sunday open da" or "can I come at 1.30?" ask about the opening hours.
     */
    private function asksAboutVisitTime(): bool
    {
        $day = '(?:(?:mon|tues|wednes|thurs|fri|satur|sun)days?|today|tomorrow|tonight)';
        $time = '(?:\\d{1,2}(?:[:.]\\d{2})?\\s*(?:am|pm|a\\.m\\.?|p\\.m\\.?|in the (?:morning|afternoon|evening))|\\d{1,2}[:.][0-5]\\d|'.self::LOOSE_TIME.')';

        return $this->matches('/^(?:(?:ok(?:ay)?|and|what about|how about)\\s+)*(?:on\\s+)?'.$day.'\\s*\\?*$/')
            || (str_word_count($this->text) <= 6 && $this->matches('/\\b(?:lunch\\s?time|early (?:in the )?morning|half past \\d{1,2}|quarter (?:past|to) \\d{1,2})\\b/'))
            || ($this->matches('/\\b'.$day.'\\b/') && $this->matches('/\\b(?:open|close|closed|closing)\\b|'.$time.'/'))
            || $this->matches('/\\b(?:come|visit|enna|ennada|ennam|drop by|pop in|be there)\\b[^.?!]*'.$time.'/')
            || $this->matches('/'.$time.'\\s*(?:ta\\s+)?(?:enna|ennada|ennam)\\b/');
    }

    /**
     * Whether the showroom is open at the time or on the day asked about, as in "can I come at 7pm on Wednesday?".
     */
    private function visitTimeAnswer(): ?string
    {
        /** @var array<string, array{0: string, 1: string}|null> $times */
        $times = config('showroom.opening_times');
        $now = now(config('showroom.timezone'));
        $abbreviations = ['tues' => 'tuesday', 'tue' => 'tuesday', 'weds' => 'wednesday', 'wed' => 'wednesday', 'thurs' => 'thursday', 'thur' => 'thursday', 'thu' => 'thursday', 'fri' => 'friday'];
        [$day, $relative] = [null, null];

        if (preg_match('/\b('.implode('|', [...array_keys($times), ...array_keys($abbreviations)]).')s?\b/', $this->text, $match)) {
            $day = $abbreviations[$match[1]] ?? $match[1];
        } elseif ($this->matches('/\b(?:today|tonight)\b/')) {
            [$day, $relative] = [strtolower($now->englishDayOfWeek), 'today'];
        } elseif ($this->matches('/\btomorrow\b/')) {
            [$day, $relative] = [strtolower($now->copy()->addDay()->englishDayOfWeek), 'tomorrow'];
        }

        [$minutes, $label, $bound] = [null, null, null];
        $span = fn (string $day): array => array_map(fn (string $time): int => (int) substr($time, 0, 2) * 60 + (int) substr($time, 3, 2), $times[$day] ?? ['00:00', '00:00']);

        // "Is the showroom open now?"
        if ($this->matches('/\b(?:open|closed)\s+(?:right\s+)?now\b|\bnow\s+open\b|\bstill open\b/')) {
            return $this->openNowAnswer($times, $span, $now);
        }

        // Without am or pm, "at 2" means 2 PM and "at 9" means 9 AM, unless they say morning.
        $hourOfDay = fn (int $hour): int => $this->matches('/\bmorning\b/') ? $hour % 12 : ($hour >= 1 && $hour <= 7 ? $hour + 12 : $hour);

        if (preg_match('/\b(\d{1,2})(?:[:.](\d{2}))?\s*(a\.?m\.?|p\.?m\.?|in the (?:morning|afternoon|evening|night)|at night|tonight|evening)(?![a-z])/', $this->text, $match) && (int) $match[1] <= 12) {
            $afternoon = (bool) preg_match('/^p|afternoon|evening|night/', $match[3]);
            $minutes = ((int) $match[1] % 12 + ($afternoon ? 12 : 0)) * 60 + (int) ($match[2] ?? 0);
        } elseif (preg_match("/\\b(\\d{1,2})(?:[:.](\\d{2}))?\\s*o'?\\s?clock\\b|\\b(\\d{1,2})[:.]([0-5]\\d)\\b(?!\\s*(?:lakhs?|lacs?|l\\b|m\\b|mn|million|cr\\b|crores?|km|kms|cc))/", $this->text, $match)) {
            $hour = (int) (($match[1] ?? '') !== '' ? $match[1] : $match[3]);
            // Nobody visits at 3 in the morning: "3 o'clock" or "1.30" means the afternoon.
            $minutes = $hourOfDay($hour) * 60 + (int) (($match[1] ?? '') !== '' ? ($match[2] ?? 0) : $match[4]);
        } elseif (preg_match('/\b(half|quarter) (past|to) (\d{1,2})\b/', $this->text, $match) && (int) $match[3] <= 12) {
            $minutes = $hourOfDay((int) $match[3]) * 60 + match (true) {
                $match[1] === 'half' => 30,
                $match[2] === 'past' => 15,
                default => -15,
            };
        } elseif (preg_match('/'.self::LOOSE_TIME.'/', $this->text, $loose) && preg_match('/^(?:(after|before|at|by|like|around|about)\s+)?(\d{1,2})(?:[:.](\d{2}))?\s*(?:ta)?$/', $loose[0], $match) && (int) $match[2] >= 1 && (int) $match[2] <= 12) {
            $minutes = $hourOfDay((int) $match[2]) * 60 + (int) ($match[3] ?? 0);
            $bound = in_array($match[1], ['after', 'before'], true) ? $match[1] : null;
        } elseif ($this->matches('/\blunch\s?time\b/')) {
            [$minutes, $label] = [12 * 60 + 30, 'lunch time'];
        } elseif ($this->matches('/\bearly (?:in the )?morning\b/')) {
            [$minutes, $label] = [7 * 60, 'early morning'];
        } elseif ($this->matches('/\b(?:tonight|at night)\b/')) {
            [$minutes, $label] = [20 * 60, 'tonight'];
        } elseif ($this->matches('/\b(?:noon|midday)\b/')) {
            $minutes = 12 * 60;
        }

        if ($minutes !== null && $minutes >= 24 * 60) {
            return null;
        }

        $label ??= $minutes === null ? null : trim("{$bound} ".$this->clockTime($minutes));
        // "After 5" fits if we're still open after 5; "before 9" fits if we open before 9.
        $fits = fn (int $opens, int $closes): bool => match ($bound) {
            'after' => $minutes < $closes,
            'before' => $minutes > $opens,
            default => $minutes >= $opens && $minutes < $closes,
        };

        if ($day !== null) {
            $name = ucfirst($day);
            $on = $relative !== null ? "{$relative} ({$name})" : "on {$name}s";

            if ($times[$day] === null) {
                return "Sorry, we're closed {$on}.";
            }

            [$opens, $closes] = $span($day);
            $open = $this->clockTime($opens, true).' – '.$this->clockTime($closes, true);

            return match (true) {
                $minutes === null => ucfirst($on)." we're open {$open}.",
                $bound === 'after' && $fits($opens, $closes) => "Yes, we're open until {$this->clockTime($closes, true)} {$on}.",
                $bound === 'before' && $fits($opens, $closes) => "Yes, we open at {$this->clockTime($opens, true)} {$on}.",
                $bound !== 'before' && $minutes >= $closes => "Sorry, we close at {$this->clockTime($closes, true)} {$on}, so {$label} is too late.",
                $bound !== 'after' && $minutes <= $opens && ($bound === 'before' || $minutes < $opens) => "Sorry, we open at {$this->clockTime($opens, true)} {$on}, so {$label} is too early.",
                default => "Yes, {$label} is fine: we're open {$open} {$on}.",
            };
        }

        if ($minutes === null) {
            if (! $this->matches('/\b(?:close|closes|closing)\b/')) {
                return null;
            }

            // "What time do you close?" means today.
            $today = strtolower($now->englishDayOfWeek);

            return ($times[$today] === null ? 'Sorry, we are closed today ('.ucfirst($today).').' : 'Today ('.ucfirst($today).') we close at '.$this->clockTime($span($today)[1], true).'.')
                .' We\'re open '.config('showroom.hours').'.';
        }

        $openDays = array_keys(array_filter($times, fn (?array $hours, string $day): bool => $hours !== null && $fits(...$span($day)), ARRAY_FILTER_USE_BOTH));
        $closedDays = array_values(array_diff(array_keys($times), $openDays));

        return match (true) {
            $closedDays === [] => "Yes, {$label} is fine any day. We're open ".config('showroom.hours').'.',
            $openDays === [] => "Sorry, {$label} is outside our opening hours. We're open ".config('showroom.hours').'.',
            default => ucfirst($label)." works {$this->daysLabel($openDays)}, but not {$this->daysLabel($closedDays)}. We're open ".config('showroom.hours').'.',
        };
    }

    /**
     * Whether the showroom is open at this moment and, if not, when it opens next.
     *
     * @param  array<string, array{0: string, 1: string}|null>  $times
     * @param  Closure(string): array{0: int, 1: int}  $span
     */
    private function openNowAnswer(array $times, Closure $span, CarbonInterface $now): string
    {
        $today = strtolower($now->englishDayOfWeek);
        $minutesNow = $now->hour * 60 + $now->minute;

        if ($times[$today] !== null) {
            [$opens, $closes] = $span($today);

            if ($minutesNow >= $opens && $minutesNow < $closes) {
                return "Yes, we're open now, until {$this->clockTime($closes, true)} today.";
            }

            if ($minutesNow < $opens) {
                return "Sorry, we're closed right now. We open today at {$this->clockTime($opens, true)}.";
            }
        }

        for ($ahead = 1; $ahead <= 7; $ahead++) {
            $day = strtolower($now->copy()->addDays($ahead)->englishDayOfWeek);

            if ($times[$day] !== null) {
                $when = $ahead === 1 ? 'tomorrow ('.ucfirst($day).')' : 'on '.ucfirst($day);

                return "Sorry, we're closed right now. We open again {$when} at {$this->clockTime($span($day)[0], true)}.";
            }
        }

        return "Sorry, we're closed right now. Please call ".config('showroom.phone').'.';
    }

    private function clockTime(int $minutes, bool $withMinutes = false): string
    {
        $hour = intdiv($minutes, 60) % 12 ?: 12;
        $suffix = $minutes >= 12 * 60 ? 'PM' : 'AM';

        return $minutes % 60 !== 0 || $withMinutes ? sprintf('%d:%02d %s', $hour, $minutes % 60, $suffix) : "{$hour} {$suffix}";
    }

    /**
     * "Monday to Saturday" for a run of days, or "Sunday".
     *
     * @param  array<int, string>  $days
     */
    private function daysLabel(array $days): string
    {
        $week = array_keys(config('showroom.opening_times'));
        $positions = array_map(fn (string $day): int => (int) array_search($day, $week, true), $days);
        $names = array_map(ucfirst(...), $days);

        return count($days) >= 3 && max($positions) - min($positions) === count($days) - 1
            ? "{$names[0]} to {$names[count($names) - 1]}"
            : $this->listOf($names);
    }

    private function hasSearchCriteria(): bool
    {
        return $this->searchFilters() !== [];
    }

    private function looksLikeSearch(): bool
    {
        // "Cheaper?" or "even cheaper" about the cars on screen.
        if ($this->context->isNotEmpty() && $this->matches('/\b(?:cheaper|less expensive|more affordable|newer|more recent|bigger|larger|roomier|smaller|(?:lower|less|fewer) (?:mileage|km|kms))\b/')) {
            return true;
        }

        // "Sort by price" reorders the search.
        if ($this->earlierSearchSteps() !== [] && $this->sortWanted([]) !== null) {
            return true;
        }

        return $this->hasSearchCriteria() || $this->modelsInStockMentioned() !== [] || $this->mentions([
            'car', 'cars', 'vehicle', 'vehicles', 'show', 'show me', 'find', 'looking for', 'search', 'available', 'stock',
            'inventory', 'options', 'recommend', 'suggest', 'anything', 'something', 'do you have', 'do u have', 'have you got',
            'cheap', 'cheapest', 'affordable', 'best', 'newest', 'latest', 'luxury', 'expensive', 'premium',
            'thiyenawada', 'tiyenawada', 'wahana', 'wahanaya', 'kar', 'karak',
        ]);
    }

    /**
     * @return array{0: string, 1?: Collection<int, Vehicle>}
     */
    private function search(): array
    {
        if ($this->stock()->isEmpty()) {
            return [$this->emptyStockReply()];
        }

        $current = $this->filtersFor($this->text);
        [$relative, $relativeWords] = $this->relativeFilters($current);
        $current = [...$current, ...$relative];
        $dropsBudget = $this->matches(self::DROP_BUDGET);
        $steps = $this->buildsOnSearch($current, $relative !== []) || $dropsBudget ? $this->earlierSearchSteps() : [];
        $earlier = $this->searchChain($steps);
        $filters = $this->mergeFilters($earlier['filters'], $current);

        if ($dropsBudget) {
            unset($filters['budget']);
        }

        // "Only Toyota" after a list of hybrids keeps looking at hybrids, when the earlier search is not known.
        if ($this->previousSearches === [] && $this->matches('/^(?:only|just|of (?:these|those|them)|among (?:these|those|them)|which of (?:these|those|them))\b/')) {
            $filters += $this->filtersFromList();
        }

        $sort = $this->keptSort($this->sortWanted($filters) ?? $earlier['sort'], $filters);
        $matches = $this->carsFitting($filters, $sort);
        $restart = '';

        // "Cheaper still" when nothing is cheaper: say so, rather than search for something else.
        if ($matches->isEmpty() && $relative !== []) {
            $others = array_diff_key($filters, $relative);
            $anyMake = array_diff_key($filters, array_flip(['brands', 'models', 'origin']));

            // "Cheaper still" after looking at the BMW means any cheaper car, not only a cheaper BMW.
            if (count($anyMake) < count($filters) && ($cheaperElsewhere = $this->carsFitting($anyMake, $sort))->isNotEmpty()) {
                $this->criteria = ['filters' => $anyMake, 'budget' => $anyMake['budget']['budget'] ?? null, 'sort' => $sort, 'first_id' => $cheaperElsewhere->first()->id];
                $this->searchUsed = trim($this->text.$relativeWords);

                return [
                    "I don't have another {$this->labelsOf(array_diff_key($filters, $anyMake))} {$this->labelsOf($relative)}, but I found "
                    .$this->carCount($cheaperElsewhere->count()).($cheaperElsewhere->count() === 1 ? ' that fits' : ' that fit').": {$this->labelsOf($anyMake)}.",
                    $cheaperElsewhere,
                ];
            }

            return [
                "I don't have anything {$this->labelsOf($relative)}".($others !== [] ? " that also fits: {$this->labelsOf($others)}." : ' in stock.')
                .' Ask me to change your search, or tell me your budget.',
                $this->context->where('status', 'Available')->values(),
            ];
        }

        // Nothing fits the earlier search and this message together: leave out the oldest asks first, then everything said before.
        if ($matches->isEmpty() && $steps !== []) {
            for ($first = 1; $first < count($steps) && $matches->isEmpty(); $first++) {
                $recent = array_slice($steps, $first);
                $chain = $this->searchChain($recent);
                $fewer = $this->mergeFilters($chain['filters'], $current);
                $fewerSort = $this->keptSort($this->sortWanted($fewer) ?? $chain['sort'], $fewer);

                if (($found = $this->carsFitting($fewer, $fewerSort))->isNotEmpty()) {
                    $leftOut = array_diff(array_column($filters, 'label'), array_column($fewer, 'label'));
                    $restart = "Nothing fits all of: {$this->labelsOf($filters)}. So I left out ".($leftOut !== [] ? implode(', ', array_unique($leftOut)) : 'what you asked first').'.';
                    [$filters, $sort, $matches] = [$fewer, $fewerSort, $found];
                }
            }

            if ($matches->isEmpty() && array_diff_key($current, $relative) !== [] && ($alone = $this->carsFitting($current, $this->sortWanted($current)))->isNotEmpty()) {
                $restart = $this->clashNote($earlier['filters'], $current) ?? "Nothing fits all of: {$this->labelsOf($filters)}. So I looked again for just what you asked now.";
                [$filters, $sort, $matches] = [$current, $this->sortWanted($current), $alone];
            }
        }

        if ($guessed = $current['budget']['budget']['guessed'] ?? null) {
            $restart = trim("No car costs as little as {$guessed}, so I read that as {$current['budget']['label']}. {$restart}");
        }

        // The whole search is kept, even after a restart, so "up to 400 then" still means the sedans asked for earlier.
        $this->searchUsed = implode("\n", array_slice([...$steps, trim($this->text.$relativeWords)], -self::MAX_SEARCH_STEPS));
        $budget = $filters['budget']['budget'] ?? null;
        $labels = $this->labelsOf($filters);
        $unknownNote = ($unknown = $this->unknownAsked()) ? 'Listings don\'t include the '.$this->listOf($unknown).', so I can\'t search by it.' : '';

        if ($this->mentions(['dollar', 'dollars', 'usd', 'us$', 'euro', 'euros', 'pounds'])) {
            $unknownNote = trim("Our prices are in Sri Lankan rupees (LKR). {$unknownNote}");
        }

        if ($this->matches('/\b(?:sold|past|previous)\s+(?:cars|vehicles|ones|listings|sales)\b|\bcars?\s+(?:you(?:\'ve| have)?\s+)?(?:already\s+)?sold\b/')) {
            $unknownNote = trim("I only show cars that are still for sale. {$unknownNote}");
        }

        if ($filters === []) {
            $this->criteria = ['sort' => $sort, 'first_id' => $matches->first()?->id];
            $intro = match ($sort) {
                'cheap' => 'Here are the most affordable cars in stock:',
                'premium' => 'Here are the most premium cars in stock:',
                'best' => 'Here are the newest, lowest-mileage cars in stock:',
                'mileage' => 'Here are the lowest-mileage cars in stock:',
                'engine' => 'Here are the cars with the biggest engines in stock:',
                default => 'Here are the latest cars in stock:',
            };

            return ["{$unknownNote} {$intro}", $matches];
        }

        if ($matches->isEmpty()) {
            if ($gone = $this->onlyUnavailableAsked($filters)) {
                return $this->soldReply($gone);
            }

            [$closest, $bestScore] = $this->closestCars($filters, $budget, [], $sort);
            $this->criteria = ['closest' => $filters];
            $order = ['cheap' => ', cheapest first', 'premium' => ', most expensive first'][$sort] ?? '';

            return [
                "{$restart} I couldn't find a car in stock that fits: {$labels}. "
                .($bestScore > 0 || $budget ? "These are the closest we have{$order}:" : 'Here are the newest cars we have instead:')." {$unknownNote}",
                $closest,
            ];
        }

        $this->criteria = ['filters' => $filters, 'budget' => $budget, 'sort' => $sort, 'first_id' => $matches->first()->id];
        $total = $matches->count();

        // "Anything else manual?" when the car on screen is the only one.
        if ($this->context->isNotEmpty() && $matches->pluck('id')->diff($this->context->pluck('id'))->isEmpty() && $this->matches('/\b(?:else|other|others|another|more)\b/')) {
            return [($total === 1 ? "The {$matches->first()->title} is the only car in stock that fits" : 'These are the only cars in stock that fit').": {$labels}.", $matches];
        }

        // "Manual is fine, what's the mileage?" with one car found answers the mileage too.
        $facts = $total === 1 ? $this->detailFacts($matches->first()) : [];
        $answered = $facts !== [] ? " The {$matches->first()->title}: ".implode(', ', $facts).'.' : '';
        $more = $total > self::MAX_RESULTS ? ' Here are '.match ($sort) {
            'cheap' => 'the most affordable '.self::MAX_RESULTS,
            'premium' => 'the most premium '.self::MAX_RESULTS,
            'best' => 'the newest '.self::MAX_RESULTS,
            'mileage' => 'the lowest-mileage '.self::MAX_RESULTS,
            'engine' => 'the '.self::MAX_RESULTS.' with the biggest engines',
            'around' => 'the '.self::MAX_RESULTS.' closest to your budget',
            default => 'the latest '.self::MAX_RESULTS,
        }.'.' : '';

        return [
            "{$restart} I found ".$this->carCount($total).($total === 1 ? ' that fits' : ' that fit').": {$labels}.{$more}{$answered} {$this->missingBrandNote($filters)} {$unknownNote} "
            .'Open one to see the full details, book a viewing or buy it online.',
            $matches,
        ];
    }

    /**
     * Why the earlier search and a follow-up have nothing in common, when there is a plain reason: the car asked about
     * is no longer for sale, or the only car that fitted misses what was just asked.
     *
     * @param  array<string, array<string, mixed>>  $earlier
     * @param  array<string, array<string, mixed>>  $current
     */
    private function clashNote(array $earlier, array $current): ?string
    {
        $fitted = $this->carsFitting($earlier, null);

        if ($fitted->isEmpty() && ($gone = $this->unavailableSubject())) {
            return "The {$gone->title} ".($gone->status === 'Reserved' ? 'is reserved for another customer' : 'has been sold').', so I looked at all our cars.';
        }

        if ($fitted->count() !== 1) {
            return null;
        }

        $car = $fitted->first();
        $misses = collect($current)->reject(fn (array $filter): bool => ($filter['test'])($car))
            ->map(fn (array $filter, string $key): string => $this->howItMisses($car, $key, $filter))
            ->unique()
            ->values()
            ->all();

        return $misses === [] ? null : "The only car that fits {$this->labelsOf($earlier)} is the {$car->title}, and {$this->listOf($misses)}. So I looked again for just what you asked now.";
    }

    /**
     * How a car differs from one thing asked for, as in "it has a manual gearbox".
     *
     * @param  array<string, mixed>  $filter
     */
    private function howItMisses(Vehicle $car, string $key, array $filter): string
    {
        if (str_starts_with($key, 'feature:')) {
            return "its listing doesn't mention {$filter['label']}";
        }

        return match (explode('#', $key)[0]) {
            'transmission' => 'it has '.$this->article(strtolower($car->transmission)).' '.strtolower($car->transmission).' gearbox',
            'fuel' => $this->fuelPhrase($car),
            'bodies' => 'it is '.$this->article($this->bodyName($car)).' '.$this->bodyName($car),
            'budget' => "it costs {$this->price($car)}",
            'brands', 'models', 'origin', 'not:brands', 'not:models' => "it is a {$car->brand} {$car->model}",
            'location' => "it is in {$car->location}",
            'year' => "it is a {$car->manufacture_year} model",
            'mileage' => 'it has done '.number_format($car->mileage).' km',
            'engine' => 'its engine is '.number_format((int) $car->engine_capacity_cc).' cc',
            'seats' => ($seats = $this->seatsOf($car)) === null ? "its listing doesn't say how many seats it has" : "it has {$seats} seats",
            default => "it doesn't fit: {$filter['label']}",
        };
    }

    /**
     * The filters one message asks for. Model names count as models, so "Wagon R" is not a wagon.
     *
     * @return array<string, array<string, mixed>>
     */
    private function filtersFor(string $text): array
    {
        $message = $this->text;
        $this->text = $text;
        $exclusions = $this->exclusions();
        $this->text = $exclusions['text'];
        $models = $this->modelsInStockMentioned();
        $this->text = $text;

        foreach ($this->namedCars()->pluck('model')->unique() as $model) {
            $this->text = trim((string) preg_replace($this->phrasePattern([mb_strtolower($model)]), ' ', $this->text));
        }

        $filters = $this->searchFilters();
        $this->text = $message;

        if ($models !== []) {
            $filters['models'] = ['label' => implode(' or ', $models), 'test' => fn (Vehicle $car): bool => in_array($car->model, $models, true)];
        }

        if ($exclusions['models'] !== []) {
            $ruledOut = $exclusions['models'];
            $filters['not:models'] = ['label' => 'not the '.implode(' or ', $ruledOut), 'test' => fn (Vehicle $car): bool => ! in_array($car->model, $ruledOut, true)];
        }

        return $filters;
    }

    /**
     * "Something cheaper" or "anything newer" than the cars on screen, and the same in words a later follow-up can read.
     *
     * @param  array<string, array<string, mixed>>  $current
     * @return array{0: array<string, array<string, mixed>>, 1: string}
     */
    private function relativeFilters(array $current): array
    {
        $cars = $this->context->where('status', 'Available');

        if ($cars->isEmpty()) {
            return [[], ''];
        }

        $than = $cars->count() === 1 ? 'the '.$cars->first()->model : 'those';
        $filters = [];
        $words = '';

        if (! isset($current['budget']) && $this->matches('/\b(?:cheaper|less expensive|more affordable|lower price|too (?:much|expensive|pricey|costly|high))\b/')) {
            $limit = (int) $cars->min('price') - 1;
            $budget = ['min' => null, 'max' => (float) $limit, 'label' => "cheaper than {$than}"];
            $filters['budget'] = ['label' => $budget['label'], 'budget' => $budget, 'test' => fn (Vehicle $car): bool => $car->price <= $limit];
            $words .= " under rs {$limit}";
        }

        $sizes = ['Hatchback' => 1, 'Sedan' => 2, 'Wagon' => 2, 'Coupe' => 2, 'SUV' => 3, 'MPV' => 3, 'Van' => 3, 'Pickup' => 3];
        $sizeOf = fn (string $body): int => $sizes[ucfirst(strtolower($body))] ?? $sizes[strtoupper($body)] ?? 2;
        $bigger = $this->matches('/\b(?:bigger|larger|roomier|more spacious|more space|more room)\b(?!\s+engine)/');
        $smaller = $this->matches('/\b(?:smaller|more compact)\b(?!\s+engine)/');

        if (! isset($current['bodies']) && ($bigger || $smaller)) {
            $size = $bigger ? $cars->max(fn (Vehicle $car): int => $sizeOf($car->body_type)) : $cars->min(fn (Vehicle $car): int => $sizeOf($car->body_type));
            $bodies = $this->stock()->pluck('body_type')->unique()
                ->filter(fn (string $body): bool => $bigger ? $sizeOf($body) > $size : $sizeOf($body) < $size)
                ->values()
                ->all();

            if ($bodies !== []) {
                $filters['bodies'] = [
                    'label' => ($bigger ? 'bigger than ' : 'smaller than ').$than,
                    'purpose' => null,
                    'test' => fn (Vehicle $car): bool => collect($bodies)->contains(fn (string $body): bool => $this->same($body, $car->body_type)),
                ];
                $words .= ' '.implode(' or ', array_map('strtolower', $bodies));
            }
        }

        if (! isset($current['year']) && $this->matches('/\b(?:newer|more recent|later model)\b/')) {
            $year = (int) $cars->max('manufacture_year');
            $filters['year'] = ['label' => "newer than {$than}", 'test' => fn (Vehicle $car): bool => $car->manufacture_year > $year];
            $words .= ' from '.($year + 1);
        }

        if (! isset($current['mileage']) && $this->matches('/\b(?:lower|less|fewer) (?:mileage|km|kms|kilomet\w*)\b/')) {
            $km = (int) $cars->min('mileage') - 1;
            $filters['mileage'] = ['label' => "lower mileage than {$than}", 'test' => fn (Vehicle $car): bool => $car->mileage <= $km];
            $words .= " under {$km} km";
        }

        return [$filters, $words];
    }

    /**
     * Whether this message narrows the earlier search ("only Toyota", "under 80 lakhs") rather than starting a new one.
     *
     * @param  array<string, array<string, mixed>>  $current
     */
    private function buildsOnSearch(array $current, bool $relative): bool
    {
        if ($this->earlierSearchSteps() === [] || $this->matches('/\b(?:any car|any cars|all cars|all your cars|start over|start again|new search|forget (?:that|it|those|this)|in stock|you have|u have|overall)\b/')) {
            return false;
        }

        // "Ok what about petrol" is "what about petrol".
        $plain = (string) preg_replace('/^(?:(?:ok(?:ay)?|k|alright|hmm+|so|fine|right|cool|great|then|yeah|yes|no|nah|machan|bro)[\s,!.]+)+/', '', $this->text);
        $short = str_word_count($plain) <= 3 && ! $this->mentions(['car', 'cars', 'vehicle', 'vehicles', 'any', 'all']);

        // "Show diesel ones" or "diesel?" narrows the cars on screen.
        if ($current !== [] && ($short || $this->matches('/\bones\b/'))) {
            return true;
        }

        if ($relative || $this->asksForResultsAgain() || preg_match('/^(?:and|also|but|only|just|what about|how about|instead|actually|preferably|same)\b|\b(?:only|instead|as well|also|still|remove|drop|exclude|excluding|except|without|is fine|is ok(?:ay)?|will do|of (?:those|these|them)|out of (?:those|these|them)|among (?:those|these|them))\b|^(?:which|what)\b.*\b(?:recommend|suggest|pick|choose|go for)\b/', $plain)) {
            return true;
        }

        // "Sort cheapest first" or "the cheapest one" reorders the cars that fit.
        if ($current === []) {
            return $this->sortWanted([]) !== null && ($this->matches('/\b(?:sort|order|arrange|rank|first|them|those|these|one|ones)\b/') || $short);
        }

        // "Diesel is fine then" after "not diesel" changes the earlier search.
        $earlier = array_map(fn (string $key): string => explode('#', $key)[0], array_keys($this->searchChain($this->earlierSearchSteps())['filters']));
        $revises = ['fuel' => 'not:fuels', 'bodies' => 'not:bodies', 'brands' => 'not:brands', 'models' => 'not:models', 'transmission' => 'not:gearboxes'];

        foreach ($revises as $key => $exclusion) {
            if (isset($current[$key]) && in_array($exclusion, $earlier, true)) {
                return true;
            }
        }

        return array_intersect_key($current, array_flip(['brands', 'models', 'bodies', 'fuel', 'origin'])) === [];
    }

    /**
     * @return array<int, string>
     */
    private function earlierSearchSteps(): array
    {
        return array_values(array_filter($this->previousSearches, fn (string $step): bool => $step !== self::MORE_MARKER));
    }

    /**
     * The filters and order of a search built up over several messages.
     *
     * @param  array<int, string>  $steps
     * @return array{filters: array<string, array<string, mixed>>, sort: string|null}
     */
    private function searchChain(array $steps): array
    {
        $message = $this->text;
        $filters = [];
        $sort = null;

        foreach ($steps as $step) {
            $filters = $this->mergeFilters($filters, $this->filtersFor($step));

            if (preg_match(self::DROP_BUDGET, $step)) {
                unset($filters['budget']);
            }

            $this->text = $step;
            $sort = $this->keptSort($this->sortWanted($filters) ?? $sort, $filters);
            $this->text = $message;
        }

        return ['filters' => $filters, 'sort' => $sort];
    }

    /**
     * The search a chain of messages ended up showing: when all its steps together fit no car, the search left out
     * the oldest steps until something fitted.
     *
     * @param  array<int, string>  $steps
     * @return array{filters: array<string, array<string, mixed>>, sort: string|null}
     */
    private function effectiveChain(array $steps): array
    {
        $chain = $this->searchChain($steps);

        if ($this->carsFitting($chain['filters'], $chain['sort'])->isNotEmpty()) {
            return $chain;
        }

        for ($first = 1; $first < count($steps); $first++) {
            $fewer = $this->searchChain(array_slice($steps, $first));

            if ($fewer['filters'] !== [] && $this->carsFitting($fewer['filters'], $fewer['sort'])->isNotEmpty()) {
                return $fewer;
            }
        }

        return $chain;
    }

    /**
     * "Around 70 lakhs" sorts by closeness to 70, but not once a later message says "up to 95".
     *
     * @param  array<string, array<string, mixed>>  $filters
     */
    private function keptSort(?string $sort, array $filters): ?string
    {
        return $sort === 'around' && ! str_starts_with($filters['budget']['label'] ?? '', 'around') ? null : $sort;
    }

    /**
     * A follow-up's filters added to an earlier search's: a new choice replaces the old one of its kind, and what is ruled out adds up.
     *
     * @param  array<string, array<string, mixed>>  $earlier
     * @param  array<string, array<string, mixed>>  $later
     * @return array<string, array<string, mixed>>
     */
    private function mergeFilters(array $earlier, array $later): array
    {
        $sameKind = ['brands' => ['brands', 'models', 'origin'], 'models' => ['brands', 'models', 'origin'], 'origin' => ['brands', 'models', 'origin']];
        // "Diesel is fine then" after "not diesel": a new choice replaces what was ruled out before.
        $ruledOut = ['brands' => ['not:brands', 'not:models'], 'models' => ['not:brands', 'not:models'], 'origin' => ['not:brands'], 'fuel' => ['not:fuels'], 'bodies' => ['not:bodies'], 'transmission' => ['not:gearboxes']];
        $merged = [];

        foreach (array_keys($later) as $key) {
            foreach ($sameKind[$key] ?? (str_starts_with($key, 'not:') ? [] : [$key]) as $old) {
                unset($earlier[$old]);
            }

            foreach ($ruledOut[$key] ?? [] as $kind) {
                $earlier = array_filter($earlier, fn (string $old): bool => explode('#', $old)[0] !== $kind, ARRAY_FILTER_USE_KEY);
            }
        }

        foreach ($earlier as $key => $filter) {
            $merged[str_starts_with($key, 'not:') ? $key.'#'.count($merged) : $key] = $filter;
        }

        return [...$merged, ...$later];
    }

    /**
     * @param  array<string, array<string, mixed>>  $filters
     * @return Collection<int, Vehicle>
     */
    private function carsFitting(array $filters, ?string $sort): Collection
    {
        return $this->sortCars(
            $this->stock()->filter(fn (Vehicle $car): bool => $this->filtersPassed($car, $filters) === count($filters)),
            $sort,
            $filters['budget']['budget'] ?? null,
        );
    }

    /**
     * @param  array<string, array<string, mixed>>  $filters
     */
    private function labelsOf(array $filters): string
    {
        return implode(', ', array_unique(array_column($filters, 'label')));
    }

    /**
     * Every filter the message asks for, each with a label and a test.
     *
     * @return array<string, array{label: string, test: Closure(Vehicle): bool, budget?: array{min: float|null, max: float|null, label: string}, purpose?: string|null, place?: string, phrases?: array<int, string>}>
     */
    private function searchFilters(): array
    {
        $filters = [];
        $exclusions = $this->exclusions();
        $message = $this->text;
        $this->text = $exclusions['text'];
        $brands = $this->brandsMentioned();

        if ($brands !== []) {
            $filters['brands'] = ['label' => implode(' or ', $brands), 'test' => fn (Vehicle $car): bool => collect($brands)->contains(fn (string $brand): bool => $this->same($brand, $car->brand))];
        }

        foreach (['brands' => 'brand', 'fuels' => 'fuel_type', 'bodies' => 'body_type', 'gearboxes' => 'transmission'] as $kind => $attribute) {
            $ruledOut = $exclusions[$kind];

            if ($ruledOut !== []) {
                $filters['not:'.$kind] = [
                    'label' => 'not '.implode(' or ', $kind === 'fuels' || $kind === 'gearboxes' ? array_map('strtolower', $ruledOut) : $ruledOut),
                    'test' => fn (Vehicle $car): bool => ! collect($ruledOut)->contains(fn (string $value): bool => $this->same($value, (string) $car->{$attribute})),
                ];
            }
        }

        if ($brands === [] && ($origin = $this->valuesMentioned(self::ORIGIN_WORDS)[0] ?? null)) {
            $makers = self::BRAND_ORIGINS[$origin];
            $filters['origin'] = ['label' => $origin, 'test' => fn (Vehicle $car): bool => collect($makers)->contains(fn (string $brand): bool => $this->same($brand, $car->brand))];
        }

        if ($fuels = $this->fuelsMentioned()) {
            $filters['fuel'] = [
                'label' => implode(' or ', array_map('strtolower', $fuels)),
                'test' => fn (Vehicle $car): bool => collect($fuels)->contains(fn (string $fuel): bool => $this->same($fuel, $car->fuel_type)),
            ];
        }

        if ($bodies = $this->bodiesFilter()) {
            $filters['bodies'] = $bodies;
        }

        if ($gearbox = $this->valuesMentioned(self::TRANSMISSIONS)[0] ?? null) {
            $filters['transmission'] = ['label' => strtolower($gearbox), 'test' => fn (Vehicle $car): bool => $this->same($gearbox, $car->transmission)];
        }

        if ($location = $this->locationFilter()) {
            // "Outside Colombo" or "except Gampaha" rules the town out.
            $town = preg_quote(mb_strtolower((string) strtok($location['place'], ' ')), '/');

            if ($this->matches('/\b(?:outside|not in|not from|not around|except(?:\s+for)?|excluding|other than|apart from|anywhere but|away from|out of|but not in|besides)\s+(?:of\s+)?(?:the\s+)?(?:city\s+of\s+)?'.$town.'\b/')) {
                $inside = $location['test'];
                $location = ['label' => "outside {$location['place']}", 'place' => $location['place'], 'test' => fn (Vehicle $car): bool => ! $inside($car)];
            }

            $filters['location'] = $location;
        }

        if ($budget = $this->budget()) {
            $filters['budget'] = [
                'label' => $budget['label'],
                'budget' => $budget,
                'test' => fn (Vehicle $car): bool => ($budget['min'] === null || $car->price >= $budget['min']) && ($budget['max'] === null || $car->price <= $budget['max']),
            ];
        }

        if (preg_match('/\b(?:under|below|less than|max(?:imum)?|up ?to|within|not more than)\s+(\d[\d,]*(?:\.\d+)?)\s*(k)?\s*(?:km|kms|kilomet\w*)\b/', $this->text, $match)) {
            $maxKm = (int) round((float) str_replace(',', '', $match[1]) * (($match[2] ?? '') === 'k' ? 1000 : 1));
            $filters['mileage'] = ['label' => 'under '.number_format($maxKm).' km', 'test' => fn (Vehicle $car): bool => $car->mileage <= $maxKm];
        }

        if ($year = $this->yearFilter()) {
            $filters['year'] = $year;
        }

        if ($engine = $this->engineFilter()) {
            $filters['engine'] = $engine;
        }

        if ($seats = $this->seatsAsked()) {
            $filters['seats'] = ['label' => "{$seats}+ seats", 'test' => fn (Vehicle $car): bool => ($this->seatsOf($car) ?? 0) >= $seats];
        }

        foreach ($this->featuresAsked() as $label => $phrases) {
            $filters['feature:'.$label] = ['label' => $label, 'phrases' => $phrases, 'test' => fn (Vehicle $car): bool => $this->hasFeature($car, $phrases) !== null];
        }

        $this->text = $message;

        return $filters;
    }

    /**
     * What the customer rules out, as in "anything but SUVs" or "not Toyota or Suzuki", and the message without it.
     *
     * @return array{text: string, brands: array<int, string>, fuels: array<int, string>, bodies: array<int, string>, gearboxes: array<int, string>, models: array<int, string>}
     */
    private function exclusions(): array
    {
        $excluded = ['text' => $this->text, 'brands' => [], 'fuels' => [], 'bodies' => [], 'gearboxes' => [], 'models' => []];
        $stop = 'please|pls|only|show|give|find|under|over|below|above|with|in|from|that|which|for|i|me|cars?|vehicles?|ones?|is|are|but|so|just';
        $pattern = "/\\b(?:except(?:\\s+for)?|not|no|other than|apart from|without|but not|(?:anything|everything|any car|any) but|excluding|exclude|remove|drop|skip|minus|take out|leave out|get rid of|filter out|don'?t want|do not want|dont want|avoid|hate|no more|not interested in)\\s+"
            ."(?:an?\\s+|the\\s+|any\\s+|all\\s+(?:the\\s+)?|from\\s+|by\\s+|made by\\s+)?((?:(?!(?:{$stop})\\b)[a-z0-9-]+(?:\\s+(?:or|and|nor)\\s+(?:the\\s+|an?\\s+)?|\\s*,\\s*(?:the\\s+|an?\\s+)?|\\s+)?){1,5})/";

        if (! preg_match_all($pattern, $this->text, $matches, PREG_SET_ORDER)) {
            return $excluded;
        }

        foreach ($matches as $match) {
            $items = preg_split('/(\\s+(?:or|and|nor)\\s+|\\s*,\\s*)/', $match[1], -1, PREG_SPLIT_DELIM_CAPTURE) ?: [];
            // "No hybrids, petrol or diesel only": what follows the comma is wanted.
            $wantedAfterComma = (bool) preg_match('/'.preg_quote(rtrim($match[0]), '/').'\s*only\b/', $this->text);
            $found = ['brands' => [], 'fuels' => [], 'bodies' => [], 'gearboxes' => [], 'models' => []];
            $kinds = null;
            $kept = '';

            for ($index = 0; $index < count($items); $index += 2) {
                $separator = $items[$index - 1] ?? '';
                $item = $this->kindsIn($items[$index]);
                $itemKinds = array_keys(array_filter($item));

                // "Not Toyota, SUV please": after a comma, another kind of thing is wanted, not ruled out.
                if ($kinds !== null && trim($separator) === ',' && ($wantedAfterComma || array_intersect($itemKinds, $kinds) === [])) {
                    break;
                }

                $kinds ??= $itemKinds;
                $kept .= $separator.$items[$index];

                foreach ($item as $kind => $values) {
                    $found[$kind] = [...$found[$kind], ...$values];
                }
            }

            if (array_merge(...array_values($found)) === []) {
                continue;
            }

            foreach ($found as $kind => $values) {
                $excluded[$kind] = array_values(array_unique([...$excluded[$kind], ...$values]));
            }

            $lead = substr($match[0], 0, strlen($match[0]) - strlen($match[1]));
            $excluded['text'] = str_replace($lead.$kept, ' ', $excluded['text']);
        }

        return $excluded;
    }

    /**
     * The brands, fuels, body types, gearboxes and models in a few words. A model named counts as the model only.
     *
     * @return array{brands: array<int, string>, fuels: array<int, string>, bodies: array<int, string>, gearboxes: array<int, string>, models: array<int, string>}
     */
    private function kindsIn(string $words): array
    {
        $message = $this->text;
        $this->text = $words;
        $models = $this->namedCars()->pluck('model')->unique()->values()->all();
        $kinds = $models !== []
            ? ['brands' => [], 'fuels' => [], 'bodies' => [], 'gearboxes' => [], 'models' => $models]
            : [
                'brands' => $this->brandsMentioned(),
                'fuels' => $this->valuesMentioned(self::FUEL_TYPES),
                'bodies' => $this->valuesMentioned(self::BODY_TYPES),
                'gearboxes' => $this->valuesMentioned(self::TRANSMISSIONS),
                'models' => [],
            ];
        $this->text = $message;

        return $kinds;
    }

    /**
     * Cars named by their model, leaving out those ruled out, as in "anything but the Premio".
     *
     * @return Collection<int, Vehicle>
     */
    private function namedCarsWanted(): Collection
    {
        $message = $this->text;
        $this->text = $this->exclusions()['text'];
        $named = $this->namedCars();
        $this->text = $message;

        return $named;
    }

    /**
     * @return array<int, string>
     */
    private function wantedBrands(): array
    {
        $message = $this->text;
        $this->text = $this->exclusions()['text'];
        $brands = $this->brandsMentioned();
        $this->text = $message;

        return $brands;
    }

    /**
     * The fuel and body type shared by every car in the latest list.
     *
     * @return array<string, array{label: string, test: Closure(Vehicle): bool}>
     */
    private function filtersFromList(): array
    {
        $filters = [];

        if ($this->list->count() < 2) {
            return $filters;
        }

        foreach (['fuel' => 'fuel_type', 'bodies' => 'body_type'] as $key => $attribute) {
            $values = $this->list->pluck($attribute)->unique();

            if ($values->count() === 1) {
                $value = (string) $values->first();
                $filters[$key] = ['label' => $key === 'fuel' ? strtolower($value) : $value, 'test' => fn (Vehicle $car): bool => $this->same($value, (string) $car->{$attribute})];
            }
        }

        return $filters;
    }

    /**
     * @param  array<string, array{label: string, test: Closure(Vehicle): bool}>  $filters
     */
    private function filtersPassed(Vehicle $car, array $filters): int
    {
        return collect($filters)->filter(fn (array $filter): bool => ($filter['test'])($car))->count();
    }

    /**
     * When nothing fits, the cars that fit the most of what was asked.
     *
     * @param  array<string, array{label: string, test: Closure(Vehicle): bool}>  $filters
     * @param  array{min: float|null, max: float|null, label: string}|null  $budget
     * @param  array<int, int>  $leaveOut
     * @return array{0: Collection<int, Vehicle>, 1: int}
     */
    private function closestCars(array $filters, ?array $budget, array $leaveOut = [], ?string $sort = null): array
    {
        $order = $this->stock()->pluck('id')->flip();
        $target = $budget ? ($budget['max'] ?? $budget['min']) : null;
        $pool = $this->stock()->reject(fn (Vehicle $car): bool => in_array($car->id, $leaveOut, true))->values();
        // A pickup that is manual is closer to "an automatic pickup" than an automatic sedan is; a body type only guessed from "family" is not.
        $weight = fn (array $filter, string $key): int => in_array(explode('#', $key)[0], ['brands', 'models', 'origin', 'bodies', 'fuel'], true) && ($filter['purpose'] ?? null) === null ? 2 : 1;
        $scored = $pool->map(fn (Vehicle $car): array => [
            'car' => $car,
            'score' => collect($filters)->filter(fn (array $filter): bool => ($filter['test'])($car))->map($weight)->sum(),
            'distance' => $target !== null ? abs($car->price - $target) : match ($sort) {
                'cheap' => $car->price,
                'premium' => -$car->price,
                default => 0,
            },
            'order' => $order[$car->id],
        ])->sort(fn (array $a, array $b): int => [$b['score'], $a['distance'], $a['order']] <=> [$a['score'], $b['distance'], $b['order']])->values();

        $bestScore = (int) ($scored->first()['score'] ?? 0);

        if ($bestScore === 0 && ! $budget) {
            return [$pool->take(2)->values(), 0];
        }

        return [$scored->take(self::MAX_RESULTS)->pluck('car')->values(), $bestScore];
    }

    /**
     * A sold or reserved car, when the brand or model asked for has nothing else for sale.
     *
     * @param  array<string, array{label: string, test: Closure(Vehicle): bool}>  $filters
     */
    private function onlyUnavailableAsked(array $filters): ?Vehicle
    {
        $brands = $this->wantedBrands();

        if ($brands === [] || $this->stock()->contains(fn (Vehicle $car): bool => ($filters['brands']['test'] ?? fn (): bool => false)($car))) {
            return null;
        }

        return Vehicle::query()->whereIn('brand', $brands)->where('status', '!=', 'Available')->latest()->first();
    }

    /**
     * Says which of several brands asked for has nothing for sale, as in "Mercedes and BMW".
     *
     * @param  array<string, array{label: string, test: Closure(Vehicle): bool}>  $filters
     */
    private function missingBrandNote(array $filters): string
    {
        if (! isset($filters['brands'])) {
            return '';
        }

        $notes = [];

        foreach ($this->wantedBrands() as $brand) {
            if ($this->stock()->contains(fn (Vehicle $car): bool => $this->same($brand, $car->brand))) {
                continue;
            }

            $gone = Vehicle::query()->where('brand', $brand)->where('status', '!=', 'Available')->latest()->first();
            $notes[] = $gone
                ? ($gone->status === 'Reserved' ? "The {$gone->title} is reserved for another customer." : "The {$gone->title} has been sold.")
                : "We have no {$brand} in stock right now.";
        }

        return implode(' ', $notes);
    }

    /**
     * @param  array<string, array{label: string, test: Closure(Vehicle): bool}>  $filters
     */
    private function sortWanted(array $filters): ?string
    {
        return match (true) {
            $this->matches('/\bhigh(?:est)?\s+to\s+low(?:est)?\b|\b(?:highest|most expensive|priciest)\s+(?:price\s+)?first\b|\bdescending\b/') => 'premium',
            $this->matches('/\blow(?:est)?\s+to\s+high(?:est)?\b|\b(?:sort|order|arrange|rank)\w*\s+(?:them\s+|it\s+)?by\s+(?:the\s+)?price\b|\bascending\b/') => 'cheap',
            $this->matches('/\b(?:sort|order|arrange|rank)\w*\s+(?:them\s+|it\s+)?by\s+(?:the\s+)?(?:mileage|km|kms)\b/') => 'mileage',
            $this->matches('/\b(?:sort|order|arrange|rank)\w*\s+(?:them\s+|it\s+)?by\s+(?:the\s+)?(?:year|age|newest)\b/') => 'best',
            $this->mentions(['cheap', 'cheapest', 'affordable', 'lowest price', 'low price', 'budget car', 'budget cars', 'tight budget', 'low budget', 'small budget', 'limited budget', 'on a budget', 'budget friendly', 'budget-friendly']) => 'cheap',
            $this->matches('/(?<!not )(?<!less )(?<!too )(?<!very )\b(?:expensive|priciest|dearest|costliest|highest price|luxury|luxurious|premium|top end|high end)\b/') => 'premium',
            $this->mentions(['low mileage', 'lowest mileage', 'lower mileage', 'less mileage', 'least mileage', 'low km', 'lowest km', 'least driven', 'less driven', 'barely driven']) => 'mileage',
            $this->mentions(['biggest engine', 'largest engine', 'bigger engine', 'big engine', 'most powerful', 'powerful']) => 'engine',
            $this->mentions(['best', 'newest', 'latest']) => 'best',
            str_starts_with($filters['budget']['label'] ?? '', 'around') => 'around',
            ($filters['bodies']['purpose'] ?? null) === 'city' => 'city',
            default => null,
        };
    }

    /**
     * @param  Collection<int, Vehicle>  $cars
     * @param  array{min: float|null, max: float|null, label: string}|null  $budget
     * @return Collection<int, Vehicle>
     */
    private function sortCars(Collection $cars, ?string $sort, ?array $budget): Collection
    {
        $middle = $budget ? (($budget['min'] ?? 0) + ($budget['max'] ?? 0)) / 2 : 0;

        return (match ($sort) {
            'cheap' => $cars->sortBy('price'),
            'premium' => $cars->sortByDesc('price'),
            'best' => $cars->sortBy(fn (Vehicle $car): string => sprintf('%04d%010d', 9999 - $car->manufacture_year, $car->mileage)),
            'mileage' => $cars->sortBy('mileage'),
            'engine' => $cars->sortByDesc(fn (Vehicle $car): int => (int) $car->engine_capacity_cc),
            'around' => $cars->sortBy(fn (Vehicle $car): float => abs($car->price - $middle)),
            'city' => $cars->sortBy(fn (Vehicle $car): string => sprintf('%d%015d', $this->same($car->body_type, 'Hatchback') ? 0 : 1, (int) $car->price)),
            default => $cars,
        })->values();
    }

    private function emptyStockReply(): string
    {
        return 'There are no cars for sale right now. Please check back soon, or call '.config('showroom.hotline').' and tell us what you are looking for.';
    }

    /**
     * The price range asked for; "guessed" is the amount as typed when it was too small to be meant literally.
     *
     * @return array{min: float|null, max: float|null, label: string, guessed?: string}|null
     */
    private function budget(): ?array
    {
        $units = 'lakhs?|lacs?|lks?|l|mn|million|m|crores?|cr|lkr|rs|rupees|k|thousand';
        $number = '\d{1,3}(?:,\d{2,3})+|\d+(?:\.\d+)?';
        $currency = '(?:\b(?:rs\.?|lkr|rupees)\s*)';
        $notMoney = '(?!\w|[.,]\d|\s*(?:cc|km|kms|kilomet|miles?|years?|yrs?|model|owners?|seats?|seater|doors?|engine|litre|liter|turbo))';

        $range = '/(\bbetween\s+)?('.$currency.'?)('.$number.')\s*('.$units.')?\s*(-|to|and)\s*('.$currency.'?)('.$number.')\s*('.$units.')?'.$notMoney.'/';

        if (preg_match($range, $this->text, $match) && ($match[5] !== 'and' || $match[1] !== '')) {
            [$lowNumber, $highNumber] = [(float) str_replace(',', '', $match[3]), (float) str_replace(',', '', $match[7])];
            $lowUnit = ($match[4] ?? '') ?: ($match[8] ?? '');
            $highUnit = ($match[8] ?? '') ?: ($match[4] ?? '');
            // "50-80" on its own means lakhs; a car never costs less than 10 lakhs, and years are higher than 1500.
            $isMoney = $lowUnit !== '' || $match[2] !== '' || $match[6] !== '' || min($lowNumber, $highNumber) >= 100000
                || (min($lowNumber, $highNumber) >= 10 && max($lowNumber, $highNumber) <= 1500);

            if ($isMoney) {
                if ($lowUnit === '' && $match[2] === '' && $match[6] === '' && max($lowNumber, $highNumber) <= 1500) {
                    $lowUnit = $highUnit = 'lakhs';
                }

                $low = $lowNumber * $this->unitValue($lowUnit);
                $high = $highNumber * $this->unitValue($highUnit);
                [$low, $high] = [min($low, $high), max($low, $high)];

                return ['min' => $low, 'max' => $high, 'label' => 'between LKR '.$this->lakhs($low).' and '.$this->lakhs($high).' lakhs'];
            }
        }

        if (! preg_match_all('/'.$currency.'?('.$number.')\s*('.$units.')?'.$notMoney.'/', $this->text, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
            return null;
        }

        foreach ($matches as $match) {
            $amount = (float) str_replace(',', '', $match[1][0]);
            $unit = $match[2][0] ?? '';
            $hasCurrency = (bool) preg_match('/^(?:rs|lkr|rupees)/', $match[0][0]) || in_array($unit, ['lkr', 'rs', 'rupees'], true);

            $before = substr($this->text, max(0, $match[0][1] - 30), min(30, $match[0][1]));

            // "2.4l" is an engine size, not 2.4 lakhs.
            if ($unit === 'l' && $amount < 10) {
                continue;
            }

            // "Under 80" with no unit means 80 lakhs.
            if ($unit === '' && ! $hasCurrency && $amount < 100000) {
                if ($amount < 10 || $amount > 1500 || ! preg_match('/\b(?:under|below|less than|max(?:imum)?(?:\s+of)?|up ?to|within|budget(?:\s+(?:is|of|around|about|under|now))?|around|about|approx\w*|over|above|more than|at least|cheaper than|not more than|no more than|stretch(?:\s+it)?\s+to|go to|(?:increase|raise|extend|push|bump|change|make|up)(?:\s+(?:it|the budget|my budget|budget))?(?:\s+up)?\s+to|till|until|limit(?:\s+is|\s+of)?|can (?:do|spend|afford|pay)|afford)\s*$/', $before)) {
                    continue;
                }

                $unit = 'lakhs';
            }

            $value = $amount * $this->unitValue($unit);
            $guessed = [];

            // "Under 80k" would be LKR 80,000, far less than any car costs, so it most likely means 80 lakhs.
            if (in_array($unit, ['k', 'thousand'], true) && $value < 100000 && $amount >= 10) {
                $guessed = ['guessed' => 'LKR '.number_format($value)];
                $value = $amount * $this->unitValue('lakhs');
            }

            if (preg_match('/\b(?:over|above|more than|at least|minimum|min|from|starting|upwards of)\s*$/', $before)) {
                $wider = substr($this->text, max(0, $match[0][1] - 60), min(60, $match[0][1]));
                // "My wife will kill me if I spend over 80 lakhs" and "nothing over 80" set a top limit.
                $limit = preg_match("/\\b(?:can'?t|cannot|won'?t|wont|don'?t|dont|do not|not|never|nothing|no|kill me|shouldn'?t|mustn'?t|unable to)\\b[^.,;!?]*$/", $wider)
                    && ! preg_match("/\\b(?:don'?t|do not|wouldn'?t|would not)\\s+mind\\b/", $wider);

                return ($limit
                    ? ['min' => null, 'max' => $value, 'label' => 'under LKR '.$this->lakhs($value).' lakhs']
                    : ['min' => $value, 'max' => null, 'label' => 'over LKR '.$this->lakhs($value).' lakhs']) + $guessed;
            }

            if (preg_match('/\b(?:around|about|approx\w*|close to|near|roughly|something like)\s*$/', $before)) {
                return ['min' => $value * 0.85, 'max' => $value * 1.15, 'label' => 'around LKR '.$this->lakhs($value).' lakhs'] + $guessed;
            }

            return ['min' => null, 'max' => $value, 'label' => 'under LKR '.$this->lakhs($value).' lakhs'] + $guessed;
        }

        return null;
    }

    private function unitValue(string $unit): float
    {
        return match (true) {
            in_array($unit, ['lakh', 'lakhs', 'lac', 'lacs', 'lk', 'lks', 'l'], true) => 100000,
            in_array($unit, ['mn', 'million', 'm'], true) => 1000000,
            in_array($unit, ['crore', 'crores', 'cr'], true) => 10000000,
            in_array($unit, ['k', 'thousand'], true) => 1000,
            default => 1,
        };
    }

    /**
     * @return array{label: string, test: Closure(Vehicle): bool}|null
     */
    private function yearFilter(): ?array
    {
        $year = '((?:19[89]|20[0-4])\d)';
        $notYear = '(?!\s*(?:km|kms|cc|lakhs?|lacs?|mn|million|rs|lkr|kilomet|l\b|m\b))';

        [$from, $to, $label] = match (true) {
            (bool) preg_match("/\b(?:from\s+|between\s+)?{$year}\s*(?:-|to|and)\s*{$year}\b{$notYear}/", $this->text, $match) => [min((int) $match[1], (int) $match[2]), max((int) $match[1], (int) $match[2]), "{$match[1]} to {$match[2]}"],
            (bool) preg_match("/\b(?:after|newer than|later than)\s+{$year}\b/", $this->text, $match) => [(int) $match[1] + 1, null, 'newer than '.$match[1]],
            (bool) preg_match("/\b(?:since|from)\s+{$year}\b{$notYear}|\b{$year}\s*(?:\+|or (?:newer|later|above|after)|and (?:newer|later|above|after)|onwards?|upwards|or more recent)/", $this->text, $match) => [(int) (($match[1] ?? '') ?: $match[2]), null, (($match[1] ?? '') ?: $match[2]).' or newer'],
            (bool) preg_match("/\b(?:before|older than)\s+{$year}\b/", $this->text, $match) => [null, (int) $match[1] - 1, 'older than '.$match[1]],
            (bool) preg_match("/\b(?:up to|until)\s+{$year}\b|\b{$year}\s*(?:or|and) (?:older|earlier|before)\b/", $this->text, $match) => [null, (int) (($match[1] ?? '') ?: $match[2]), (($match[1] ?? '') ?: $match[2]).' or older'],
            (bool) preg_match("/\b{$year}\b{$notYear}/", $this->text, $match) => [(int) $match[1], (int) $match[1], "{$match[1]} model"],
            default => [null, null, null],
        };

        if ($label === null) {
            return null;
        }

        return ['label' => $label, 'test' => fn (Vehicle $car): bool => ($from === null || $car->manufacture_year >= $from) && ($to === null || $car->manufacture_year <= $to)];
    }

    /**
     * @return array{label: string, test: Closure(Vehicle): bool}|null
     */
    private function engineFilter(): ?array
    {
        $direction = '(?:\s*(\+|or (?:more|above|bigger|higher|over)|and (?:above|more|over)|or (?:less|below|smaller|lower|under)|and (?:below|less|under)))?';
        $litres = false;

        if (preg_match('/\b(?:(under|below|less than|up to|over|above|more than|at least)\s+)?(\d{3,4})\s*cc\b'.$direction.'/', $this->text, $match)) {
            $cc = (int) $match[2];
        } elseif (preg_match('/\b(?:(under|below|less than|up to|over|above|more than|at least)\s+)?(\d(?:\.\d)?)\s*(?:litres?|liters?|ltrs?|(?<=\.\d)l|(?<=\.\d )l)\b'.$direction.'/', $this->text, $match)) {
            $cc = (int) round((float) $match[2] * 1000);
            $litres = true;
        } else {
            return null;
        }

        $direction = ($match[1] ?? '') ?: match (true) {
            ! isset($match[3]) => '',
            (bool) preg_match('/\+|more|above|bigger|higher|over/', $match[3]) => 'or more',
            default => 'under',
        };

        return match ($direction) {
            'up to' => ['label' => "up to {$cc} cc", 'test' => fn (Vehicle $car): bool => $car->engine_capacity_cc !== null && $car->engine_capacity_cc <= $cc],
            'under', 'below', 'less than' => ['label' => "under {$cc} cc", 'test' => fn (Vehicle $car): bool => $car->engine_capacity_cc !== null && $car->engine_capacity_cc < $cc],
            'over', 'above', 'more than' => ['label' => "over {$cc} cc", 'test' => fn (Vehicle $car): bool => $car->engine_capacity_cc !== null && $car->engine_capacity_cc > $cc],
            'at least', 'or more' => ['label' => "{$cc} cc or more", 'test' => fn (Vehicle $car): bool => $car->engine_capacity_cc !== null && $car->engine_capacity_cc >= $cc],
            default => ['label' => "{$cc} cc", 'test' => fn (Vehicle $car): bool => $car->engine_capacity_cc !== null && abs($car->engine_capacity_cc - $cc) <= ($litres ? 100 : 50)],
        };
    }

    private function seatsAsked(): ?int
    {
        $words = implode('|', array_keys(self::NUMBER_WORDS));

        if (! preg_match('/\b(\d{1,2}|'.$words.')\s*-?\s*(?:seaters?|seats?)\b|\b(?:for|fits?|carry|seat|take)\s+(\d{1,2}|'.$words.')\s+(?:people|persons|passengers|adults|pax)\b/', $this->text, $match)) {
            return null;
        }

        $match[1] = ($match[1] ?? '') ?: $match[2];

        return self::NUMBER_WORDS[$match[1]] ?? (int) $match[1];
    }

    private function seatsOf(Vehicle $car): ?int
    {
        foreach ((array) $car->features as $feature) {
            if (preg_match('/(\d{1,2})\s*-?\s*seat/i', (string) $feature, $match)) {
                return (int) $match[1];
            }
        }

        return null;
    }

    /**
     * Features asked for, by name => the ways of writing it.
     *
     * @return array<string, array<int, string>>
     */
    private function featuresAsked(): array
    {
        $asked = [];

        foreach (self::FEATURE_GROUPS as $group) {
            if ($group[0] === 'leather seats' && $this->matches('/\b(?:fake|faux|synthetic|imitation|artificial|pu)\s+leather/')) {
                continue;
            }

            if ($this->mentions($group)) {
                $asked[$group[0]] = $group;
            }
        }

        $known = $this->stock()->flatMap(fn (Vehicle $car): array => (array) $car->features)
            ->map(fn (mixed $feature): string => mb_strtolower(trim((string) $feature)))
            ->filter(fn (string $feature): bool => mb_strlen($feature) >= 3 && ! preg_match('/\d\s*-?\s*seat/', $feature))
            ->unique();

        $fakeLeather = $this->matches('/\b(?:fake|faux|synthetic|imitation|artificial|pu)\s+leather/');

        foreach ($known as $feature) {
            if ($fakeLeather && str_contains($feature, 'leather')) {
                continue;
            }

            $covered = collect($asked)->flatten()->contains(fn (string $phrase): bool => str_contains($feature, $phrase) || str_contains($phrase, $feature));

            if (! $covered && $this->mentions([$feature])) {
                $asked[$feature] = [$feature];
            }
        }

        return $asked;
    }

    /**
     * The car's listed feature that matches one of the phrases, if any.
     *
     * @param  array<int, string>  $phrases
     */
    private function hasFeature(Vehicle $car, array $phrases): ?string
    {
        foreach ((array) $car->features as $feature) {
            $written = mb_strtolower((string) $feature);

            if (preg_match('/\b(?:fake|faux|synthetic|imitation|artificial)\b/', implode(' ', $phrases)) && ! preg_match('/\b(?:fake|faux|synthetic|imitation|artificial)\b/', $written)) {
                continue;
            }

            foreach ($phrases as $phrase) {
                if (str_contains($written, $phrase) || str_contains($phrase, $written)) {
                    return (string) $feature;
                }
            }
        }

        return null;
    }

    /**
     * @return array{label: string, test: Closure(Vehicle): bool, purpose: string|null}|null
     */
    private function bodiesFilter(): ?array
    {
        $bodies = array_values(array_unique($this->valuesMentioned(self::BODY_TYPES)));
        $purpose = null;

        if (in_array('Van', $bodies, true)) {
            // Sri Lankans call people carriers such as the Noah "vans".
            $bodies[] = 'MPV';
        }

        if ($this->mentions(['family', 'family car', 'family cars'])) {
            $purpose = 'family';
            // A family of four fits in a hatchback; a bigger family needs a bigger car.
            $small = (bool) preg_match('/\bfamily of (?:[2-5]|two|three|four|five)\b/', $this->text);
            $bodies = $bodies ?: ($small ? ['Hatchback', 'SUV', 'Sedan', 'MPV', 'Wagon'] : ['SUV', 'Sedan', 'MPV', 'Wagon']);
        } elseif ($bodies === [] && ($this->mentions(['city car', 'city cars', 'daily use', 'small car', 'small cars', 'compact', 'compact car', 'for the city', 'city driving', 'town car', 'easy to park', 'tiny car', 'little car']) || $this->smallCarAsked())) {
            $purpose = 'city';
            $bodies = $this->mentions(['small car', 'small cars', 'compact', 'compact car', 'easy to park', 'tiny car', 'little car']) || $this->smallCarAsked() ? ['Hatchback'] : ['Hatchback', 'Sedan'];
        }

        if ($bodies === []) {
            return null;
        }

        $label = match ($purpose) {
            'family' => 'family cars',
            'city' => 'small city cars',
            default => implode(' or ', $bodies),
        };

        return ['label' => $label, 'purpose' => $purpose, 'test' => fn (Vehicle $car): bool => collect($bodies)->contains(fn (string $body): bool => $this->same($body, $car->body_type))];
    }

    /** "Something small" means a small car, but not "a small budget" or "a small advance". */
    private function smallCarAsked(): bool
    {
        return $this->matches('/\b(?:small|smaller|tiny)\b(?!\s+(?:budget|advance|deposit|family|engine|issue|problem|scratch\w*|dents?|amount|payment|fee|question|thing))/');
    }

    /**
     * @return array{label: string, place: string, test: Closure(Vehicle): bool}|null
     */
    private function locationFilter(): ?array
    {
        if (preg_match('/\bcolombo\s*0?([1-9]|1[0-5])\b/', $this->text, $match)) {
            $place = 'Colombo '.str_pad($match[1], 2, '0', STR_PAD_LEFT);
            $pattern = '/\bcolombo\s*0?'.$match[1].'\b/i';

            return ['label' => "in {$place}", 'place' => $place, 'test' => fn (Vehicle $car): bool => (bool) preg_match($pattern, (string) $car->location)];
        }

        $towns = collect(self::LOCATIONS)
            ->merge($this->stock()->map(fn (Vehicle $car): string => trim((string) preg_replace('/[\d,(].*$/', '', mb_strtolower((string) $car->location)))))
            ->filter(fn (string $town): bool => mb_strlen($town) >= 3)
            ->unique();
        $places = [];

        foreach ($towns as $town) {
            // "Colombo traffic is mad" says where the car will be driven, not where it should be.
            $quoted = str_replace(' ', '\s+', preg_quote($town, '/'));

            if ($this->mentions([$town]) && ! $this->matches('/\b'.$quoted.'\s+(?:traffic|roads?|streets?|rush|jams?)\b|\b(?:driving|drive|traffic|roads?)\s+(?:in|around|through)\s+'.$quoted.'\b/')) {
                $places[ucwords($town)] = '/(?<![\w-])'.str_replace(' ', '[\s-]+', preg_quote($town, '/')).'(?![\w-])/i';
            }
        }

        if ($places !== []) {
            // "Kandy or Colombo" looks in both towns.
            return [
                'label' => 'in '.implode(' or ', array_keys($places)),
                'place' => (string) array_key_first($places),
                'test' => fn (Vehicle $car): bool => collect($places)->contains(fn (string $pattern): bool => (bool) preg_match($pattern, (string) $car->location)),
            ];
        }

        return null;
    }

    /**
     * @return array<string, string>
     */
    private function brandAliases(): array
    {
        if ($this->brandAliasesCache === null) {
            $aliases = self::BRANDS;

            foreach (Vehicle::query()->distinct()->pluck('brand') as $brand) {
                $aliases[mb_strtolower((string) $brand)] ??= (string) $brand;
            }

            $this->brandAliasesCache = $aliases;
        }

        return $this->brandAliasesCache;
    }

    /**
     * @return array<int, string>
     */
    private function brandsMentioned(): array
    {
        return array_values(array_unique($this->valuesMentioned($this->brandAliases())));
    }

    /**
     * @return array<int, string>
     */
    private function fuelsMentioned(): array
    {
        $fuels = array_values(array_unique($this->valuesMentioned(self::FUEL_TYPES)));

        // "electric seats" or "electric windows" are features, not the fuel.
        if (in_array('Electric', $fuels, true) && $this->matches('/\belectric\s+(?:seats?|windows?|mirrors?|sunroof|tailgate|parking brake|steering|doors?)\b/') && ! $this->mentions(['ev', 'electric car', 'electric cars', 'electric vehicle'])) {
            $fuels = array_values(array_diff($fuels, ['Electric']));
        }

        return $fuels;
    }

    /**
     * @return array<int, string>
     */
    private function modelsInStockMentioned(): array
    {
        return $this->namedCars()->where('status', 'Available')->pluck('model')->unique()->values()->all();
    }

    /**
     * @return array<int, string>
     */
    private function modelNames(): array
    {
        return $this->modelNamesCache ??= Vehicle::query()->distinct()->pluck('model')
            ->filter(fn (?string $model): bool => filled($model))
            ->map(fn (string $model): string => $model)
            ->values()
            ->all();
    }

    /**
     * Cars named by their model, for sale first.
     *
     * @return Collection<int, Vehicle>
     */
    private function namedCars(): Collection
    {
        $models = collect($this->modelNames())->filter(fn (string $model): bool => $this->mentionsModel(mb_strtolower($model)))->values();

        if ($models->isEmpty()) {
            return collect();
        }

        return collect(Vehicle::query()->whereIn('model', $models)
            ->orderByRaw("case when status = 'Available' then 0 else 1 end")
            ->latest()
            ->get()
            ->all());
    }

    /** The full model, or a distinctive word of a longer one, as in "Prado" for "Land Cruiser Prado". */
    private function mentionsModel(string $model): bool
    {
        if ($this->mentionsModelName($model)) {
            return true;
        }

        if (! str_contains($model, ' ')) {
            return false;
        }

        $generic = [...array_keys(self::BODY_TYPES), ...array_keys(self::FUEL_TYPES), ...array_keys(self::BRANDS), ...self::MODEL_FILLER_WORDS];

        return collect(explode(' ', $model))
            ->filter(fn (string $word): bool => mb_strlen($word) >= 4 && ! in_array($word, $generic, true))
            ->contains(fn (string $word): bool => $this->mentionsModelName($word));
    }

    private function mentionsModelName(string $name): bool
    {
        if (! in_array($name, self::AMBIGUOUS_MODELS, true)) {
            return $this->mentions([$name]);
        }

        $brands = implode('|', array_map(fn (string $brand): string => preg_quote($brand, '/'), array_keys($this->brandAliases())));
        // In a comparison, "aqua and fit" names the Fit.
        $comparing = $this->matches('/\b(?:compare|comparison|vs\.?|versus|difference)\b/') ? '|compare|and|or|vs\.?|versus|with|&|,' : '';

        $quoted = preg_quote($name, '/');
        $others = collect($this->modelNames())
            ->flatMap(fn (string $model): array => array_unique([mb_strtolower($model), mb_strtolower((string) Str::afterLast($model, ' '))]))
            ->reject(fn (string $model): bool => mb_strlen($model) < 3 || in_array($model, self::AMBIGUOUS_MODELS, true))
            ->map(fn (string $model): string => preg_quote($model, '/'))
            ->unique()
            ->implode('|');
        // "Fit and Aqua" or "aqua da leaf" names both.
        $joined = $others !== '' && $this->matches('/\b(?:'.$others.')\s*(?:and|or|&|,|vs\.?|da|saha)\s*(?:the\s+)?'.$quoted.'\b|\b'.$quoted.'\s*(?:and|or|&|,|vs\.?|da|saha)\s*(?:the\s+)?(?:'.$others.')\b/');

        return ($joined || $this->matches('/(?:\b(?:the|'.$brands.$comparing.')|,)\s*'.$quoted.'\b/')) && $this->matches('/(?<![\w-])'.$quoted.'(?![\w-])/');
    }

    /** The only car for sale of the one brand named, as in "how much is the toyota". */
    private function onlyCarOfNamedBrand(): ?Vehicle
    {
        $brands = $this->brandsMentioned();

        if (count($brands) !== 1) {
            return null;
        }

        $cars = $this->stock()->filter(fn (Vehicle $car): bool => $this->same($brands[0], $car->brand));

        return $cars->count() === 1 ? $cars->first() : null;
    }

    /**
     * Positions in the latest list for "the second one" or "the first and the third", -1 for "the last one".
     *
     * @return array<int, int>
     */
    private function ordinalPositions(): array
    {
        $words = implode('|', array_keys(self::ORDINALS));
        $pattern = '/\b(?:the\s+)?('.$words.')\s+(?:one|car|vehicle|option|result|listing)s?\b'
            .'|\bthe\s+('.$words.')(?=\s*(?:[?.!,&]|$|and\b|or\b|vs\b|versus\b|with\b|please\b|pls\b))'
            .'|\b('.$words.')(?=\s*(?:and|or|vs|&|,)\s*(?:the\s+)?(?:'.$words.')\b)'
            .'|(?:(?<=\band )|(?<=\bor )|(?<=\bvs )|(?<=& )|(?<=, ))(?:the\s+)?('.$words.')\b'
            .'|(?:\bnumber|\bno\.?|#)\s*([1-5])\b/';

        if ($this->list->isNotEmpty() && preg_match('/\b(?:the\s+)?first\s+(two|three|2|3)\b/', $this->text, $match)) {
            return in_array($match[1], ['two', '2'], true) ? [0, 1] : [0, 1, 2];
        }

        if (! preg_match_all($pattern, $this->text, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
            return [];
        }

        $positions = [];

        foreach ($matches as $match) {
            $before = substr($this->text, max(0, $match[0][1] - 12), min(12, $match[0][1]));
            $withThe = str_starts_with($match[0][0], 'the') || (bool) preg_match('/\bthe\s*$/', $before);

            // "My first car" or "first car for uni" with no list on screen is not a position in a list.
            if (! $withThe && ($this->list->isEmpty() || preg_match('/\b(?:my|a|an|our|his|her|their|your)\s*$/', $before))) {
                continue;
            }

            $word = ($match[1][0] ?? '') ?: (($match[2][0] ?? '') ?: (($match[3][0] ?? '') ?: ($match[4][0] ?? '')));
            $positions[] = $word !== '' ? self::ORDINALS[$word] : ((int) $match[5][0]) - 1;
        }

        return array_values(array_unique($positions));
    }

    private function listItem(int $position): ?Vehicle
    {
        $list = $this->list->values();

        return $position === -1 ? $list->last() : $list->get($position);
    }

    /** "The cheaper one" or "the diesel one" from the latest list. */
    private function relativeCar(): ?Vehicle
    {
        $pool = ($this->list->isNotEmpty() ? $this->list : $this->context)->where('status', 'Available')->values();
        $comparatives = 'cheaper|cheapest|less expensive|cheap|dearer|more expensive|most expensive|priciest|pricier|newer|newest|latest|older|oldest';

        // "The cheaper Suzuki": the cheaper of the Suzukis shown.
        if (preg_match('/\bthe\s+(?:'.$comparatives.')\s+([a-z0-9-]+)\b/', $this->text, $match) && ! in_array($match[1], ['one', 'car', 'cars', 'vehicle', 'option', 'mileage'], true)) {
            $value = self::FUEL_TYPES[$match[1]] ?? self::BODY_TYPES[$match[1]] ?? self::TRANSMISSIONS[$match[1]] ?? $this->brandAliases()[$match[1]] ?? $this->brandAliases()[rtrim($match[1], 's')] ?? null;

            if ($value !== null) {
                $pool = $pool->filter(fn (Vehicle $car): bool => collect([$car->fuel_type, $car->body_type, $car->transmission, $car->brand])
                    ->contains(fn (?string $trait): bool => $this->same((string) $trait, $value)))->values();
                $message = $this->text;
                $this->text = str_replace($match[0], substr($match[0], 0, -strlen($match[1])).'one', $this->text);
                $car = $pool->count() === 1 ? $pool->first() : ($pool->count() > 1 ? $this->relativeCar() : null);
                $this->text = $message;

                return $car;
            }
        }

        if ($pool->count() < 2) {
            return null;
        }

        return match (true) {
            $this->matches('/\bthe\s+(?:cheaper|cheapest|less expensive|cheap)\s+one\b/') => $pool->sortBy('price')->first(),
            $this->matches('/\bthe\s+(?:dearer|more expensive|most expensive|priciest|pricier)\s+one\b/') => $pool->sortByDesc('price')->first(),
            $this->matches('/\bthe\s+(?:newer|newest|latest)\s+one\b/') => $pool->sortByDesc('manufacture_year')->first(),
            $this->matches('/\bthe\s+(?:older|oldest)\s+one\b/') => $pool->sortBy('manufacture_year')->first(),
            $this->matches('/\bthe\s+(?:lower|lowest|less) mileage one\b|\bthe one with (?:the\s+)?(?:lower|lowest|less|least) (?:mileage|km)\b/') => $pool->sortBy('mileage')->first(),
            $this->matches('/\bthe\s+(?:higher|highest|more) mileage one\b|\bthe one with (?:the\s+)?(?:higher|highest|more|most) (?:mileage|km)\b/') => $pool->sortByDesc('mileage')->first(),
            $this->matches('/\\bthe other (?:one|car)\\b/') => ($others = $pool->reject(fn (Vehicle $car): bool => $this->context->contains('id', $car->id)))->count() === 1 ? $others->first() : null,
            default => $this->carByWord($pool),
        };
    }

    /**
     * "The diesel one" or "the Toyota one": the only car in the list with that trait.
     *
     * @param  Collection<int, Vehicle>  $pool
     */
    private function carByWord(Collection $pool): ?Vehicle
    {
        if (! preg_match('/\bthe\s+([a-z0-9-]+)\s+one\b/', $this->text, $match)) {
            return null;
        }

        $word = $match[1];
        $value = self::FUEL_TYPES[$word] ?? self::BODY_TYPES[$word] ?? self::TRANSMISSIONS[$word] ?? $this->brandAliases()[$word] ?? null;

        if ($value === null) {
            return null;
        }

        $matching = $pool->filter(fn (Vehicle $car): bool => collect([$car->fuel_type, $car->body_type, $car->transmission, $car->brand])
            ->contains(fn (?string $trait): bool => $this->same((string) $trait, $value)));

        return $matching->count() === 1 ? $matching->first() : null;
    }

    /** The car "it" refers to: the one car in context, or the only one still for sale. */
    private function pointerCar(): ?Vehicle
    {
        if (! $this->matches("/\b(?:it|its|it's|this|that|this one|that one|this car|that car|the car)\b/")) {
            return null;
        }

        if ($this->context->count() === 1) {
            return $this->context->first();
        }

        $available = $this->context->where('status', 'Available');

        return $available->count() === 1 ? $available->first() : $this->unavailableSubject();
    }

    private function reasonFor(Vehicle $car): string
    {
        // A closest car says what it misses, as in "Fits: Pickup. Not: automatic."
        if (isset($this->criteria['closest'])) {
            $fits = collect($this->criteria['closest'])->partition(fn (array $filter): bool => ($filter['test'])($car));
            $fitting = $fits[0]->pluck('label')->unique()->implode(', ');
            $missing = $fits[1]->pluck('label')->unique()->implode(', ');

            // A car that fits none of it is described instead, as when the brand asked for isn't in stock.
            if ($fitting !== '') {
                return "Fits: {$fitting}. Not: {$missing}. {$this->price($car)}.";
            }
        }

        $filters = $this->criteria['filters'] ?? [];
        $budget = $this->criteria['budget'] ?? null;
        $sort = $this->criteria['sort'] ?? null;
        $reasons = [];

        if ($sort === 'cheap' && ($this->criteria['first_id'] ?? null) === $car->id) {
            $reasons[] = $filters === [] ? 'lowest price in stock' : 'lowest price that fits';
        }

        if ($budget) {
            $reasons[] = $this->price($car).match (true) {
                str_starts_with($budget['label'], 'around') => ', close to your budget',
                str_starts_with($budget['label'], 'cheaper') => '',
                $budget['max'] !== null => ', within your budget',
                default => '',
            };
        }

        if (isset($filters['fuel'])) {
            $reasons[] = $car->fuel_type;
        }

        if (isset($filters['bodies'])) {
            $reasons[] = $car->body_type.match ($filters['bodies']['purpose'] ?? null) {
                'family' => ' for the family',
                'city' => ' for city driving',
                default => '',
            };
        }

        if (isset($filters['transmission'])) {
            $reasons[] = $car->transmission;
        }

        if (isset($filters['location'])) {
            $reasons[] = "in {$car->location}";
        }

        if (isset($filters['year'])) {
            $reasons[] = "{$car->manufacture_year} model";
        }

        if (isset($filters['mileage'])) {
            $reasons[] = number_format($car->mileage).' km';
        }

        if (isset($filters['engine'])) {
            $reasons[] = number_format((int) $car->engine_capacity_cc).' cc';
        }

        if (isset($filters['seats'])) {
            $reasons[] = $this->seatsOf($car).' seats';
        }

        foreach ($filters as $key => $filter) {
            if (str_starts_with($key, 'feature:')) {
                $reasons[] = 'has '.($this->hasFeature($car, $filter['phrases'] ?? [$filter['label']]) ?? $filter['label']);
            }
        }

        if ($sort === 'cheap' && ! $budget) {
            $reasons[] = $this->price($car);
        }

        if ($sort === 'best') {
            $reasons[] = "{$car->manufacture_year} model with ".number_format($car->mileage).' km';
        }

        if ($sort === 'mileage') {
            $reasons[] = number_format($car->mileage).' km';
        }

        if ($sort === 'engine' && $car->engine_capacity_cc) {
            $reasons[] = number_format((int) $car->engine_capacity_cc).' cc';
        }

        if ($sort === 'premium' && ! $budget) {
            $reasons[] = $this->price($car);
        }

        $reasons = array_values(array_unique(array_filter($reasons)));

        if ($reasons === []) {
            return "{$car->manufacture_year} {$car->fuel_type} {$car->body_type} in {$car->location}, {$this->price($car)}.";
        }

        return ucfirst(implode(', ', array_slice($reasons, 0, 3))).'.';
    }

    private function greeting(): string
    {
        return "Hello! I'm AutoMart's showroom assistant. Ask me about cars in stock, prices, how to buy online, or our showroom.";
    }

    private function help(): string
    {
        return 'I can find cars for you (try "hybrid SUVs under 150 lakhs" or "cheapest automatic car"), tell you a car\'s price and mileage, '
            .'compare cars, explain how to buy online by card, and give our showroom, opening hours and contact details.';
    }

    private function summary(Vehicle $car): string
    {
        return "{$this->price($car)}, {$car->manufacture_year} model, ".number_format($car->mileage)." km, {$car->fuel_type}, "
            ."{$car->transmission}, {$car->body_type}, in {$car->location}";
    }

    private function fuelPhrase(Vehicle $car): string
    {
        $fuel = strtolower($car->fuel_type);

        return match ($fuel) {
            'hybrid' => 'it is a hybrid',
            'electric' => 'it is electric',
            default => "it runs on {$fuel}",
        };
    }

    private function bodyName(Vehicle $car): string
    {
        return in_array(strtoupper($car->body_type), ['SUV', 'MPV'], true) ? strtoupper($car->body_type) : strtolower($car->body_type);
    }

    private function article(string $word): string
    {
        return preg_match('/^(?:[aeio]|suv|mpv|ev\b)/i', $word) ? 'an' : 'a';
    }

    private function carCount(int $count): string
    {
        return $count === 1 ? '1 car' : "{$count} cars";
    }

    /**
     * @param  array<int, string>  $items
     */
    private function listOf(array $items, string $conjunction = 'or'): string
    {
        return count($items) <= 1 ? implode('', $items) : implode(', ', array_slice($items, 0, -1))." {$conjunction} ".end($items);
    }

    private function price(Vehicle $car): string
    {
        return 'LKR '.$this->lakhs($car->price).' lakhs';
    }

    private function lakhs(float $rupees): string
    {
        return rtrim(rtrim(number_format($rupees / 100000, 2), '0'), '.');
    }

    private function same(string $first, string $second): bool
    {
        return strcasecmp(trim($first), trim($second)) === 0;
    }

    /**
     * Cars for sale, newest listing first.
     *
     * @return Collection<int, Vehicle>
     */
    private function stock(): Collection
    {
        return $this->stockCache ??= collect(Vehicle::query()->where('status', 'Available')->orderByDesc('created_at')->orderByDesc('id')->get()->all());
    }

    /**
     * @param  array<int, int>  $ids
     * @return Collection<int, Vehicle>
     */
    private function vehiclesInOrder(array $ids): Collection
    {
        $ids = array_values(array_unique(array_filter($ids, fn (mixed $id): bool => is_int($id) && $id > 0)));

        if ($ids === []) {
            return collect();
        }

        $cars = Vehicle::query()->whereIn('id', $ids)->get()->keyBy('id');

        return collect($ids)->map(fn (int $id): ?Vehicle => $cars->get($id))->filter()->values();
    }

    /**
     * @return Collection<int, Vehicle>
     */
    private function collectionOf(?Vehicle $car): Collection
    {
        return $car ? collect([$car]) : collect();
    }

    /**
     * @param  array<string, string>  $map
     * @return array<int, string>
     */
    private function valuesMentioned(array $map): array
    {
        $found = [];

        foreach ($map as $phrase => $value) {
            if (preg_match($this->phrasePattern([(string) $phrase]), $this->text, $match, PREG_OFFSET_CAPTURE)) {
                $found[$match[0][1]] ??= $value;
            }
        }

        ksort($found);

        return array_values($found);
    }

    /**
     * @param  array<int, string>  $phrases
     */
    private function mentions(array $phrases): bool
    {
        return $phrases !== [] && (bool) preg_match($this->phrasePattern($phrases), $this->text);
    }

    /**
     * Whole words only, so "card" is not "car" and "Mercedes" is not "rce".
     *
     * @param  array<int, string>  $phrases
     */
    private function phrasePattern(array $phrases): string
    {
        $alternatives = array_map(fn (string $phrase): string => str_replace(' ', '\s+', preg_quote($phrase, '/')), $phrases);

        return '/(?<![\w-])(?:'.implode('|', $alternatives).')(?![\w-])/u';
    }

    private function matches(string $pattern): bool
    {
        return (bool) preg_match($pattern, $this->text);
    }

    private function normalise(string $message): string
    {
        $text = mb_strtolower(trim($message));
        $text = str_replace(['’', '‘', '“', '”', '–', '—'], ["'", "'", '"', '"', '-', '-'], $text);
        $text = (string) preg_replace('/\s+/', ' ', $text);

        // "1 crore 30 lakhs" is 130 lakhs.
        $text = (string) preg_replace_callback('/\b(\d+(?:\.\d+)?)\s*(?:crores?|cr)\s*(?:and\s+|&\s*)?(\d+(?:\.\d+)?)\s*(?:lakhs?|lacs?|lks?|l)\b/', fn (array $match): string => ((float) $match[1] * 100 + (float) $match[2]).' lakhs', $text);

        // "Estate work" is plantation work, not an estate car.
        $text = (string) preg_replace('/\b(?:tea |rubber |coconut )?estate (work|use|roads?|jobs?|purposes?|duty|duties)\b|\bfor (?:the|my|our|an?) estate\b/', 'plantation $1', $text);

        // Sinhala: "family ekata hondai mokakda" is "which is good for a family"; "hondai" is "good", not Honda.
        $text = (string) preg_replace('/\b([a-z ]+?)\s+(?:ekata|walata)\s+(?:hondai|hoda|hondama|honda)\s+(?:mokakda|monawada|kauda)\b/', 'which is good for $1', $text);
        $text = (string) preg_replace(['/\bhondai\b/', '/\bhondama\b/', '/\bheta\b/'], ['good', 'best', 'tomorrow'], $text);

        // "Budget lakhs 60" is 60 lakhs, and "9 mil" is 9 million.
        $text = (string) preg_replace('/(?<![\d.])(?<!\d\s)\b(?:lakhs?|lks?|lacs?)\s+(\d{1,3}(?:\.\d+)?)\b(?!\s*(?:lakhs?|lks?|lacs?|km|kms|model|year|\d))/', '$1 lakhs', $text);
        $text = (string) preg_replace('/\b(\d+(?:\.\d+)?)\s*mil\b/', '$1 million', $text);

        // Sinhala days and "kiyatada" (at what time).
        $text = (string) preg_replace(
            ['/\birida\b/', '/\bsanduda\b/', '/\bangaharuwada\b/', '/\bbadada\b/', '/\bbrahaspathinda\b/', '/\bsikurada\b/', '/\bsenasurada\b/', '/\b(?:kiyatada|kiyata da|keeyatada)\b/'],
            ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'what time'],
            $text,
        );

        // Sinhala: "50 lakshayakata" is "50 lakhs".
        $text = (string) preg_replace('/\b(\d+(?:\.\d+)?)\s*laksha\w*/', '$1 lakhs', $text);

        // Sinhala: "80ta adui" is "under 80".
        $text = (string) preg_replace('/\b(\d+(?:\.\d+)?)\s*(lakhs?|lks?|l|laksha\w*)?\s*(?:ta|kata)?\s+(?:adui|adu|aduwen|athule|athulata|walata)\b/', 'under $1 $2', $text);

        // "wagonr" and "landcruiser" are the Wagon R and the Land Cruiser.
        foreach ($this->modelSpellings() as $pattern => $model) {
            $text = (string) preg_replace($pattern, $model, $text);
        }

        return (string) preg_replace_callback('/(?<![a-z])[a-z]{4,}(?![a-z])/', fn (array $word): string => $this->correctedSpelling($word[0]), $text);
    }

    /**
     * Patterns for multi-word model names written joined up or hyphenated => the name as stored.
     *
     * @return array<string, string>
     */
    private function modelSpellings(): array
    {
        $spellings = [];

        foreach ($this->modelNames() as $model) {
            $model = mb_strtolower($model);
            $words = preg_split('/[\s-]+/', $model) ?: [];

            for ($start = 0; $start < count($words); $start++) {
                for ($length = 2; $start + $length <= count($words); $length++) {
                    $slice = array_slice($words, $start, $length);

                    if (mb_strlen(implode('', $slice)) < 5) {
                        continue;
                    }

                    $quoted = array_map(fn (string $word): string => preg_quote($word, '/'), $slice);

                    if (preg_match('/'.implode('[\s-]+', $quoted).'/', $model, $written)) {
                        $spellings['/(?<![\w-])'.implode('[\s-]?', $quoted).'(?![\w-])/'] = $written[0];
                    }
                }
            }
        }

        return $spellings;
    }

    /** "toyta" is Toyota and "aqau" is Aqua, but only for brands, models and car words. */
    private function correctedSpelling(string $word): string
    {
        $vocabulary = $this->vocabulary();

        if (isset($vocabulary[$word]) || in_array($word, self::REAL_WORDS, true)) {
            return $word;
        }

        foreach (array_keys($vocabulary) as $target) {
            $shortest = min(strlen($word), strlen($target));
            $distance = levenshtein($word, $target);

            if (($shortest >= 5 && $distance === 1) || ($shortest >= 8 && $distance === 2) || $this->isSwap($word, $target)) {
                return $target;
            }
        }

        return $word;
    }

    /** Two neighbouring letters swapped, as in "aqau". */
    private function isSwap(string $word, string $target): bool
    {
        if (strlen($word) !== strlen($target) || $word === $target) {
            return false;
        }

        $differences = array_keys(array_diff_assoc(str_split($word), str_split($target)));

        return count($differences) === 2 && $differences[1] === $differences[0] + 1
            && $word[$differences[0]] === $target[$differences[1]] && $word[$differences[1]] === $target[$differences[0]];
    }

    /**
     * @return array<string, true>
     */
    private function vocabulary(): array
    {
        if ($this->vocabularyCache !== null) {
            return $this->vocabularyCache;
        }

        $words = [
            ...array_keys(self::BRANDS), ...array_map('mb_strtolower', array_values($this->brandAliases())),
            'hybrid', 'petrol', 'diesel', 'electric', 'sedan', 'hatchback', 'wagon', 'pickup', 'coupe', 'automatic', 'manual',
        ];

        foreach ($this->modelNames() as $model) {
            foreach (preg_split('/[\s-]+/', mb_strtolower($model)) ?: [] as $word) {
                if (! in_array($word, self::MODEL_FILLER_WORDS, true)) {
                    $words[] = $word;
                }
            }
        }

        $words = array_filter($words, fn (string $word): bool => mb_strlen($word) >= 4 && preg_match('/^[a-z]+$/', $word));

        return $this->vocabularyCache = array_fill_keys(array_values(array_unique($words)), true);
    }
}
