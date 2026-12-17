export interface Vehicle {
  id: number;
  title: string;
  brand: string;
  model: string;
  manufacture_year: number;
  price: number;
  mileage: number;
  fuel_type: string;
  transmission: string;
  body_type?: string | null;
  location: string;
  primary_image_url: string;
  status: string;
}

export const BRANDS = ['Toyota', 'Honda', 'Suzuki', 'Nissan', 'Mitsubishi', 'Mazda', 'Hyundai', 'Kia', 'BMW'];

export const BODY_TYPES = ['Hatchback', 'Sedan', 'SUV', 'Wagon', 'MPV', 'Van', 'Pickup', 'Coupe'];

export const FUEL_TYPES = ['Petrol', 'Hybrid', 'Diesel', 'Electric'];

export function formatLakhs(price: number) {
  return `LKR ${(price / 100000).toFixed(2)} Lakhs`;
}

export function formatRupees(amount: number | string) {
  return `LKR ${Number(amount).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
}
