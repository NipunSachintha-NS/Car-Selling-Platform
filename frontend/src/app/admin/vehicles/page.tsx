'use client';

import { useCallback, useEffect, useRef, useState } from 'react';
import Link from 'next/link';
import { useRouter } from 'next/navigation';
import { 
  LayoutDashboard, 
  Car, 
  Inbox, 
  PlusCircle, 
  Search, 
  Trash2, 
  Edit3, 
  ExternalLink, 
  RefreshCw, 
  X, 
  UploadCloud,
  ImageIcon,
  LogOut
} from 'lucide-react';
import { authFetch } from '@/lib/api';

interface Vehicle {
  id: number;
  title: string;
  brand: string;
  model: string;
  manufacture_year: number;
  price: number;
  mileage: number;
  fuel_type: string;
  transmission: string;
  engine_capacity_cc?: number;
  body_type?: string;
  location: string;
  description?: string;
  features?: string[];
  primary_image_url: string;
  gallery_images?: string[];
  status: 'Available' | 'Reserved' | 'Sold';
}

export default function AdminVehiclesPage() {
  const router = useRouter();
  const [vehicles, setVehicles] = useState<Vehicle[]>([]);
  const [loading, setLoading] = useState(true);
  const [search, setSearch] = useState('');
  const [statusFilter, setStatusFilter] = useState<string>('All');

  // Modal State for Add & Edit
  const [showModal, setShowModal] = useState(false);
  const [editingId, setEditingId] = useState<number | null>(null);
  const [featureInput, setFeatureInput] = useState('');
  const [uploadingPrimary, setUploadingPrimary] = useState(false);
  const [uploadingGallery, setUploadingGallery] = useState(false);

  const primaryFileInputRef = useRef<HTMLInputElement | null>(null);
  const galleryFileInputRef = useRef<HTMLInputElement | null>(null);

  const [formData, setFormData] = useState({
    title: '',
    brand: 'Toyota',
    model: '',
    manufacture_year: 2020,
    price: '',
    mileage: '',
    fuel_type: 'Petrol',
    transmission: 'Automatic',
    engine_capacity_cc: '1500',
    body_type: 'Sedan',
    location: 'Colombo',
    description: '',
    features: [] as string[],
    primary_image_url: '',
    gallery_images: [] as string[],
    status: 'Available' as Vehicle['status'],
  });

  const fetchVehicles = useCallback(async () => {
    setLoading(true);
    try {
      const res = await fetch('http://127.0.0.1:8000/api/vehicles', { cache: 'no-store' });
      if (res.ok) {
        const json = await res.json();
        setVehicles(json.data || []);
      }
    } catch (err) {
      console.error('Failed to load vehicles', err);
    } finally {
      setLoading(false);
    }
  }, []);

  // Auth Guard
  useEffect(() => {
    const token = localStorage.getItem('admin_token');
    if (!token) {
      router.replace('/admin/login');
      return;
    }

    const initialLoad = window.setTimeout(() => void fetchVehicles(), 0);
    return () => window.clearTimeout(initialLoad);
  }, [fetchVehicles, router]);

  // Upload a single file to /api/upload
  const uploadFile = async (file: File): Promise<string | null> => {
    const data = new FormData();
    data.append('image', file);

    const res = await authFetch('http://127.0.0.1:8000/api/upload', {
      method: 'POST',
      body: data,
    });

    if (!res.ok) throw new Error('Upload failed');
    const json = await res.json();
    return json.url || null;
  };

  // Handle Primary Image Upload
  const handlePrimaryFileChange = async (e: React.ChangeEvent<HTMLInputElement>) => {
    const file = e.target.files?.[0];
    if (!file) return;

    setUploadingPrimary(true);
    try {
      const uploadedUrl = await uploadFile(file);
      if (uploadedUrl) {
        setFormData((prev) => ({ ...prev, primary_image_url: uploadedUrl }));
      }
    } catch {
      alert('Failed to upload image. Ensure it is PNG/JPG under 5MB.');
    } finally {
      setUploadingPrimary(false);
    }
  };

  // Handle Multi-Angle Gallery Image Upload
  const handleGalleryFileChange = async (e: React.ChangeEvent<HTMLInputElement>) => {
    const files = e.target.files;
    if (!files || files.length === 0) return;

    setUploadingGallery(true);
    try {
      const uploadPromises = Array.from(files).map((f) => uploadFile(f));
      const urls = await Promise.all(uploadPromises);
      const validUrls = urls.filter((u): u is string => Boolean(u));

      setFormData((prev) => ({
        ...prev,
        gallery_images: [...prev.gallery_images, ...validUrls],
      }));
    } catch {
      alert('Error uploading one or more gallery photos.');
    } finally {
      setUploadingGallery(false);
    }
  };

  const removeGalleryImage = (idxToRemove: number) => {
    setFormData((prev) => ({
      ...prev,
      gallery_images: prev.gallery_images.filter((_, idx) => idx !== idxToRemove),
    }));
  };

  const handleStatusToggle = async (id: number, newStatus: Vehicle['status']) => {
    try {
      const token = localStorage.getItem('admin_token');
      const res = await fetch(`http://127.0.0.1:8000/api/vehicles/${id}`, {
        method: 'PATCH',
        headers: {
          Accept: 'application/json',
          'Content-Type': 'application/json',
          Authorization: `Bearer ${token}`,
        },
        body: JSON.stringify({ status: newStatus }),
      });

      if (res.ok) {
        setVehicles((prev) =>
          prev.map((v) => (v.id === id ? { ...v, status: newStatus } : v))
        );
      }
    } catch {
      alert('Failed to update status');
    }
  };

  const handleDelete = async (id: number, title: string) => {
    if (!confirm(`Are you sure you want to permanently delete "${title}"?`)) return;

    try {
      const token = localStorage.getItem('admin_token');
      const res = await fetch(`http://127.0.0.1:8000/api/vehicles/${id}`, {
        method: 'DELETE',
        headers: {
          Accept: 'application/json',
          Authorization: `Bearer ${token}`,
        },
      });

      if (res.ok) {
        setVehicles((prev) => prev.filter((v) => v.id !== id));
      } else {
        alert('Failed to delete vehicle.');
      }
    } catch {
      alert('Server connection error.');
    }
  };

  const openAddModal = () => {
    setEditingId(null);
    setFormData({
      title: '',
      brand: 'Toyota',
      model: '',
      manufacture_year: 2020,
      price: '',
      mileage: '',
      fuel_type: 'Petrol',
      transmission: 'Automatic',
      engine_capacity_cc: '1500',
      body_type: 'Sedan',
      location: 'Colombo',
      description: '',
      features: ['Push Start', 'Reverse Camera', 'Multifunction Steering'],
      primary_image_url: '',
      gallery_images: [],
      status: 'Available',
    });
    setShowModal(true);
  };

  const openEditModal = (car: Vehicle) => {
    setEditingId(car.id);
    setFormData({
      title: car.title,
      brand: car.brand,
      model: car.model,
      manufacture_year: car.manufacture_year,
      price: car.price.toString(),
      mileage: car.mileage.toString(),
      fuel_type: car.fuel_type,
      transmission: car.transmission,
      engine_capacity_cc: car.engine_capacity_cc ? car.engine_capacity_cc.toString() : '1500',
      body_type: car.body_type || 'Sedan',
      location: car.location,
      description: car.description || '',
      features: Array.isArray(car.features) ? car.features : [],
      primary_image_url: car.primary_image_url,
      gallery_images: Array.isArray(car.gallery_images) ? car.gallery_images : [],
      status: car.status,
    });
    setShowModal(true);
  };

  const handleAddFeature = () => {
    if (featureInput.trim() && !formData.features.includes(featureInput.trim())) {
      setFormData({
        ...formData,
        features: [...formData.features, featureInput.trim()],
      });
      setFeatureInput('');
    }
  };

  const handleRemoveFeature = (tag: string) => {
    setFormData({
      ...formData,
      features: formData.features.filter((f) => f !== tag),
    });
  };

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();

    if (!formData.primary_image_url) {
      alert('Please upload or provide a primary cover photo for the vehicle.');
      return;
    }

    const payload = {
      ...formData,
      price: Number(formData.price),
      mileage: Number(formData.mileage),
      manufacture_year: Number(formData.manufacture_year),
      engine_capacity_cc: Number(formData.engine_capacity_cc),
    };

    try {
      const token = localStorage.getItem('admin_token');
      if (!token) {
        router.replace('/admin/login');
        return;
      }

      const url = editingId
        ? `http://127.0.0.1:8000/api/vehicles/${editingId}`
        : 'http://127.0.0.1:8000/api/vehicles';
      const method = editingId ? 'PUT' : 'POST';

      const res = await fetch(url, {
        method,
        headers: {
          Accept: 'application/json',
          'Content-Type': 'application/json',
          Authorization: `Bearer ${token}`,
        },
        body: JSON.stringify(payload),
      });

      if (res.ok) {
        setShowModal(false);
        fetchVehicles();
      } else {
        const errorData = await res.json().catch(() => null);
        const validationMessage = errorData?.errors
          ? Object.values(errorData.errors).flat().join('\n')
          : errorData?.message;

        if (res.status === 401) {
          localStorage.removeItem('admin_token');
          localStorage.removeItem('admin_user');
          router.replace('/admin/login');
          return;
        }

        alert(validationMessage || `Operation failed (HTTP ${res.status}).`);
      }
    } catch {
      alert('Network error connecting to API.');
    }
  };

  const filteredVehicles = vehicles.filter((v) => {
    const matchesFilter = statusFilter === 'All' || v.status === statusFilter;
    const matchesSearch =
      v.title.toLowerCase().includes(search.toLowerCase()) ||
      v.brand.toLowerCase().includes(search.toLowerCase()) ||
      v.model.toLowerCase().includes(search.toLowerCase()) ||
      v.location.toLowerCase().includes(search.toLowerCase());
    return matchesFilter && matchesSearch;
  });

  return (
    <div className="min-h-screen bg-[#070709] text-slate-200 flex font-poppins text-xs select-none antialiased">
      
      {/* 1. Left ERP Sidebar */}
      <aside className="w-56 bg-[#0c0d11] border-r border-[#1a1b22] flex flex-col justify-between flex-shrink-0">
        <div>
          <div className="h-14 px-4 flex items-center justify-between border-b border-[#1a1b22]">
            <Link href="/admin" className="font-playfair text-base font-black text-white tracking-wider flex items-center gap-1.5">
              <span>Auto</span><span className="text-red-600">Mart</span>
              <span className="text-[9px] font-mono font-bold bg-[#1b1d26] text-slate-400 px-1.5 py-0.5 rounded border border-white/5">
                ERP
              </span>
            </Link>
          </div>

          <div className="p-3 space-y-5">
            <div>
              <span className="text-[10px] uppercase font-bold text-slate-600 px-2 tracking-wider block mb-1">
                Main
              </span>
              <Link 
                href="/admin" 
                className="flex items-center gap-2.5 px-2.5 py-1.5 rounded-lg text-slate-400 hover:bg-white/5 hover:text-slate-200 transition"
              >
                <LayoutDashboard className="w-3.5 h-3.5" />
                <span>Dashboard</span>
              </Link>
            </div>

            <div>
              <span className="text-[10px] uppercase font-bold text-slate-600 px-2 tracking-wider block mb-1">
                Dealership
              </span>
              <div className="space-y-0.5">
                <Link 
                  href="/admin/vehicles" 
                  className="flex items-center justify-between px-2.5 py-1.5 rounded-lg bg-[#181a24] text-white font-semibold"
                >
                  <div className="flex items-center gap-2.5">
                    <Car className="w-3.5 h-3.5 text-red-500" />
                    <span>Manage Stock</span>
                  </div>
                  <span className="text-[10px] font-mono text-slate-400">{vehicles.length}</span>
                </Link>

                <Link 
                  href="/admin/inquiries" 
                  className="flex items-center justify-between px-2.5 py-1.5 rounded-lg text-slate-400 hover:bg-white/5 hover:text-slate-200 transition"
                >
                  <div className="flex items-center gap-2.5">
                    <Inbox className="w-3.5 h-3.5" />
                    <span>Inquiries Desk</span>
                  </div>
                </Link>
              </div>
            </div>

            <div>
              <span className="text-[10px] uppercase font-bold text-slate-600 px-2 tracking-wider block mb-1">
                Shortcuts
              </span>
              <div className="space-y-0.5">
                <Link 
                  href="/inventory" 
                  target="_blank"
                  className="flex items-center gap-2.5 px-2.5 py-1.5 rounded-lg text-slate-400 hover:bg-white/5 hover:text-slate-200 transition"
                >
                  <ExternalLink className="w-3.5 h-3.5" />
                  <span>Public Catalog</span>
                </Link>
              </div>
            </div>
          </div>
        </div>

        <div className="p-3 border-t border-[#1a1b22]">
          <Link
            href="/admin/login"
            onClick={() => {
              localStorage.removeItem('admin_token');
              localStorage.removeItem('admin_user');
            }}
            className="w-full flex items-center gap-2 px-2.5 py-1.5 rounded-lg text-slate-400 hover:text-red-400 hover:bg-white/5 transition"
          >
            <LogOut className="w-3.5 h-3.5" />
            <span>Logout</span>
          </Link>
        </div>
      </aside>

      {/* 2. Main Desk View */}
      <main className="flex-1 flex flex-col min-w-0 overflow-y-auto">
        
        {/* Top Header */}
        <header className="h-14 px-8 border-b border-[#1a1b22] flex items-center justify-between flex-shrink-0 bg-[#070709]">
          <div className="flex items-center gap-2 text-xs font-semibold text-slate-300">
            <Car className="w-3.5 h-3.5 text-slate-400" />
            <span>Vehicle Inventory Control Desk</span>
          </div>

          <div className="flex items-center gap-3">
            <button
              onClick={fetchVehicles}
              className="p-2 rounded-xl bg-white/5 hover:bg-white/10 text-slate-300 transition"
              title="Refresh Inventory"
            >
              <RefreshCw className={`w-3.5 h-3.5 ${loading ? 'animate-spin' : ''}`} />
            </button>

            <button
              onClick={openAddModal}
              className="px-4 py-2 bg-red-600 hover:bg-red-500 text-white rounded-xl text-xs font-bold flex items-center gap-2 shadow-lg shadow-red-600/25 transition"
            >
              <PlusCircle className="w-4 h-4" />
              <span>Add Vehicle</span>
            </button>
          </div>
        </header>

        {/* Content Container */}
        <div className="p-8 space-y-6 max-w-[1550px]">
          
          {/* Controls: Filter Pills + Search */}
          <div className="flex flex-col sm:flex-row items-center justify-between gap-4">
            
            <div className="flex items-center gap-2 bg-[#12151d] p-1.5 rounded-2xl border border-slate-800">
              {(['All', 'Available', 'Reserved', 'Sold'] as const).map((tab) => (
                <button
                  key={tab}
                  onClick={() => setStatusFilter(tab)}
                  className={`px-4 py-1.5 rounded-xl text-xs font-semibold transition ${
                    statusFilter === tab
                      ? 'bg-red-600 text-white shadow-md'
                      : 'text-slate-400 hover:text-white'
                  }`}
                >
                  {tab}
                </button>
              ))}
            </div>

            <div className="relative w-full sm:w-80">
              <Search className="w-4 h-4 absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-500" />
              <input
                type="text"
                placeholder="Search by title, brand, location..."
                value={search}
                onChange={(e) => setSearch(e.target.value)}
                className="w-full bg-[#0e0f14] border border-[#1b1d26] text-xs font-medium text-white placeholder-slate-600 pl-10 pr-4 py-2 rounded-xl focus:outline-none focus:border-red-600 transition"
              />
            </div>

          </div>

          {/* Vehicles Management Table */}
          <div className="bg-[#0e0f14] border border-[#1b1d26] rounded-2xl overflow-hidden shadow-xl">
            {loading ? (
              <div className="py-20 text-center text-slate-500 text-xs font-medium">
                Loading vehicle inventory...
              </div>
            ) : filteredVehicles.length === 0 ? (
              <div className="py-20 text-center text-slate-500 text-xs font-medium">
                No vehicles matching this filter.
              </div>
            ) : (
              <div className="overflow-x-auto">
                <table className="w-full text-left border-collapse">
                  <thead>
                    <tr className="border-b border-[#181920] bg-[#12131a]/60 text-[10px] font-bold uppercase tracking-wider text-slate-400">
                      <th className="py-3.5 px-6">Vehicle Asset</th>
                      <th className="py-3.5 px-6">Powertrain &amp; Gearbox</th>
                      <th className="py-3.5 px-6">Odometer</th>
                      <th className="py-3.5 px-6">Price (LKR)</th>
                      <th className="py-3.5 px-6">Status Pipeline</th>
                      <th className="py-3.5 px-6 text-right">Actions</th>
                    </tr>
                  </thead>
                  <tbody className="divide-y divide-[#181920] text-xs">
                    {filteredVehicles.map((car) => (
                      <tr key={car.id} className="hover:bg-white/[0.02] transition-colors">
                        
                        {/* Vehicle Image & Name */}
                        <td className="py-4 px-6">
                          <div className="flex items-center gap-3">
                            <img
                              src={car.primary_image_url}
                              alt={car.title}
                              className="w-14 h-10 object-cover rounded-lg border border-white/10"
                            />
                            <div>
                              <span className="font-bold text-white block">{car.title}</span>
                              <span className="text-[11px] text-slate-500">
                                {car.brand} &bull; {car.manufacture_year} &bull; {car.location}
                              </span>
                            </div>
                          </div>
                        </td>

                        {/* Powertrain */}
                        <td className="py-4 px-6 text-slate-300">
                          <span>{car.fuel_type}</span>
                          <span className="block text-[11px] text-slate-500">
                            {car.transmission} &bull; {car.engine_capacity_cc || 1500} CC
                          </span>
                        </td>

                        {/* Mileage */}
                        <td className="py-4 px-6 text-slate-300 font-mono">
                          {car.mileage.toLocaleString()} km
                        </td>

                        {/* Price */}
                        <td className="py-4 px-6">
                          <span className="font-bold text-red-400 font-playfair text-sm block">
                            LKR {(car.price / 100000).toFixed(2)} Lakhs
                          </span>
                          <span className="text-[10px] text-slate-500 font-mono">
                            Rs. {Number(car.price).toLocaleString()}
                          </span>
                        </td>

                        {/* Status Toggle Dropdown */}
                        <td className="py-4 px-6">
                          <select
                            value={car.status}
                            onChange={(e) => handleStatusToggle(car.id, e.target.value as Vehicle['status'])}
                            className={`text-[11px] font-bold rounded-lg px-2.5 py-1 border focus:outline-none transition ${
                              car.status === 'Available'
                                ? 'bg-emerald-500/10 text-emerald-400 border-emerald-500/30'
                                : car.status === 'Reserved'
                                ? 'bg-amber-500/10 text-amber-400 border-amber-500/30'
                                : 'bg-slate-500/10 text-slate-400 border-slate-500/30'
                            }`}
                          >
                            <option value="Available" className="bg-[#0e0f14] text-emerald-400">Available</option>
                            <option value="Reserved" className="bg-[#0e0f14] text-amber-400">Reserved</option>
                            <option value="Sold" className="bg-[#0e0f14] text-slate-400">Sold</option>
                          </select>
                        </td>

                        {/* Actions */}
                        <td className="py-4 px-6 text-right">
                          <div className="flex items-center justify-end gap-2">
                            <Link
                              href={`/vehicles/${car.id}`}
                              target="_blank"
                              className="p-1.5 bg-white/5 hover:bg-white/10 rounded-lg text-slate-400 hover:text-white transition"
                              title="Preview Public Page"
                            >
                              <ExternalLink className="w-3.5 h-3.5" />
                            </Link>

                            <button
                              onClick={() => openEditModal(car)}
                              className="p-1.5 bg-blue-500/10 hover:bg-blue-500/20 text-blue-400 rounded-lg transition"
                              title="Edit Vehicle & Price"
                            >
                              <Edit3 className="w-3.5 h-3.5" />
                            </button>

                            <button
                              onClick={() => handleDelete(car.id, car.title)}
                              className="p-1.5 bg-red-500/10 hover:bg-red-500/20 text-red-400 rounded-lg transition"
                              title="Delete / Delist"
                            >
                              <Trash2 className="w-3.5 h-3.5" />
                            </button>
                          </div>
                        </td>

                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            )}
          </div>

        </div>
      </main>

      {/* 3. Add / Edit Vehicle Modal with Drag-and-Drop / File Uploaders */}
      {showModal && (
        <div className="fixed inset-0 bg-black/80 backdrop-blur-sm z-50 flex items-center justify-center p-4">
          <div className="bg-[#0e0f14] border border-[#1b1d26] rounded-3xl p-7 max-w-3xl w-full max-h-[90vh] overflow-y-auto shadow-2xl">
            <div className="flex items-center justify-between pb-4 border-b border-[#181920] mb-5">
              <div>
                <h3 className="font-playfair text-lg font-bold text-white">
                  {editingId ? 'Edit Vehicle Details & Photos' : 'Add New Inventory Vehicle'}
                </h3>
                <p className="text-[11px] text-slate-500">Provide direct specs and upload real vehicle images</p>
              </div>
              <button
                onClick={() => setShowModal(false)}
                className="p-1 rounded-lg text-slate-400 hover:text-white"
              >
                <X className="w-5 h-5" />
              </button>
            </div>

            <form onSubmit={handleSubmit} className="space-y-5">
              
              {/* PRIMARY IMAGE UPLOADER */}
              <div className="p-4 bg-[#12131a] rounded-2xl border border-white/5 space-y-3">
                <div className="flex items-center justify-between">
                  <label className="block text-slate-300 font-bold uppercase tracking-wider text-[11px]">
                    Primary Cover Photo *
                  </label>
                  {uploadingPrimary && (
                    <span className="text-[11px] text-red-500 animate-pulse font-medium">Uploading cover photo...</span>
                  )}
                </div>

                <div className="flex items-center gap-4">
                  {/* Thumbnail Preview */}
                  <div className="w-28 h-20 bg-[#1b1d26] rounded-xl overflow-hidden border border-white/10 flex items-center justify-center flex-shrink-0">
                    {formData.primary_image_url ? (
                      <img
                        src={formData.primary_image_url}
                        alt="Primary Cover"
                        className="w-full h-full object-cover"
                      />
                    ) : (
                      <ImageIcon className="w-6 h-6 text-slate-600" />
                    )}
                  </div>

                  {/* Upload Picker & URL Input */}
                  <div className="flex-1 space-y-2">
                    <input
                      type="file"
                      ref={primaryFileInputRef}
                      accept="image/png, image/jpeg, image/webp"
                      onChange={handlePrimaryFileChange}
                      className="hidden"
                    />

                    <button
                      type="button"
                      disabled={uploadingPrimary}
                      onClick={() => primaryFileInputRef.current?.click()}
                      className="px-4 py-2 bg-white/10 hover:bg-white/15 text-white rounded-xl text-xs font-semibold flex items-center gap-2 transition disabled:opacity-50"
                    >
                      <UploadCloud className="w-4 h-4 text-red-500" />
                      <span>{formData.primary_image_url ? 'Replace Cover Photo' : 'Upload Cover Photo'}</span>
                    </button>

                    <input
                      type="text"
                      placeholder="Or paste direct image URL (https://...)"
                      value={formData.primary_image_url}
                      onChange={(e) => setFormData({ ...formData, primary_image_url: e.target.value })}
                      className="w-full bg-[#181a24] border border-slate-800 rounded-xl px-3 py-1.5 text-[11px] text-white focus:outline-none focus:border-red-600"
                    />
                  </div>
                </div>
              </div>

              {/* MULTI-ANGLE GALLERY UPLOADER */}
              <div className="p-4 bg-[#12131a] rounded-2xl border border-white/5 space-y-3">
                <div className="flex items-center justify-between">
                  <div>
                    <label className="block text-slate-300 font-bold uppercase tracking-wider text-[11px]">
                      Multi-Angle Gallery Photos
                    </label>
                    <span className="text-[10px] text-slate-500">Interior, dashboard, engine bay, rear angle</span>
                  </div>

                  <input
                    type="file"
                    multiple
                    ref={galleryFileInputRef}
                    accept="image/png, image/jpeg, image/webp"
                    onChange={handleGalleryFileChange}
                    className="hidden"
                  />

                  <button
                    type="button"
                    disabled={uploadingGallery}
                    onClick={() => galleryFileInputRef.current?.click()}
                    className="px-3 py-1.5 bg-red-600/10 hover:bg-red-600/20 text-red-400 border border-red-500/30 rounded-xl text-xs font-semibold flex items-center gap-1.5 transition disabled:opacity-50"
                  >
                    <PlusCircle className="w-3.5 h-3.5" />
                    <span>{uploadingGallery ? 'Uploading...' : 'Add Gallery Photos'}</span>
                  </button>
                </div>

                {/* Gallery Previews Grid */}
                {formData.gallery_images.length > 0 ? (
                  <div className="grid grid-cols-4 sm:grid-cols-6 gap-2 pt-1">
                    {formData.gallery_images.map((imgUrl, idx) => (
                      <div key={idx} className="relative group w-full h-16 rounded-xl overflow-hidden border border-white/10 bg-[#1b1d26]">
                        <img src={imgUrl} alt={`Angle ${idx + 1}`} className="w-full h-full object-cover" />
                        <button
                          type="button"
                          onClick={() => removeGalleryImage(idx)}
                          className="absolute top-1 right-1 p-1 bg-black/70 hover:bg-red-600 text-white rounded-md opacity-0 group-hover:opacity-100 transition"
                          title="Remove photo"
                        >
                          <X className="w-3 h-3" />
                        </button>
                      </div>
                    ))}
                  </div>
                ) : (
                  <p className="text-[11px] text-slate-600 italic">No additional gallery photos added yet.</p>
                )}
              </div>

              {/* BASIC DETAILS */}
              <div>
                <label className="block text-slate-400 uppercase tracking-wider font-semibold mb-1">Listing Title</label>
                <input
                  type="text"
                  required
                  placeholder="e.g. 2021 Toyota Corolla Touring WxB"
                  value={formData.title}
                  onChange={(e) => setFormData({ ...formData, title: e.target.value })}
                  className="w-full bg-[#14151c] border border-slate-800 rounded-xl p-3 text-white focus:outline-none focus:border-red-600 transition"
                />
              </div>

              <div className="grid grid-cols-2 gap-4">
                <div>
                  <label className="block text-slate-400 uppercase tracking-wider font-semibold mb-1">Brand</label>
                  <select
                    value={formData.brand}
                    onChange={(e) => setFormData({ ...formData, brand: e.target.value })}
                    className="w-full bg-[#14151c] border border-slate-800 rounded-xl p-3 text-white focus:outline-none focus:border-red-600 transition"
                  >
                    <option value="Toyota">Toyota</option>
                    <option value="Honda">Honda</option>
                    <option value="Suzuki">Suzuki</option>
                    <option value="Nissan">Nissan</option>
                    <option value="Mitsubishi">Mitsubishi</option>
                    <option value="Mercedes-Benz">Mercedes-Benz</option>
                    <option value="BMW">BMW</option>
                  </select>
                </div>

                <div>
                  <label className="block text-slate-400 uppercase tracking-wider font-semibold mb-1">Model</label>
                  <input
                    type="text"
                    required
                    placeholder="Corolla"
                    value={formData.model}
                    onChange={(e) => setFormData({ ...formData, model: e.target.value })}
                    className="w-full bg-[#14151c] border border-slate-800 rounded-xl p-3 text-white focus:outline-none focus:border-red-600 transition"
                  />
                </div>
              </div>

              <div className="grid grid-cols-3 gap-4">
                <div>
                  <label className="block text-slate-400 uppercase tracking-wider font-semibold mb-1">Asking Price (LKR)</label>
                  <input
                    type="number"
                    required
                    placeholder="12500000"
                    value={formData.price}
                    onChange={(e) => setFormData({ ...formData, price: e.target.value })}
                    className="w-full bg-[#14151c] border border-slate-800 rounded-xl p-3 text-white focus:outline-none focus:border-red-600 transition"
                  />
                </div>
                <div>
                  <label className="block text-slate-400 uppercase tracking-wider font-semibold mb-1">Mileage (km)</label>
                  <input
                    type="number"
                    required
                    placeholder="34000"
                    value={formData.mileage}
                    onChange={(e) => setFormData({ ...formData, mileage: e.target.value })}
                    className="w-full bg-[#14151c] border border-slate-800 rounded-xl p-3 text-white focus:outline-none focus:border-red-600 transition"
                  />
                </div>
                <div>
                  <label className="block text-slate-400 uppercase tracking-wider font-semibold mb-1">Year</label>
                  <input
                    type="number"
                    required
                    value={formData.manufacture_year}
                    onChange={(e) => setFormData({ ...formData, manufacture_year: Number(e.target.value) })}
                    className="w-full bg-[#14151c] border border-slate-800 rounded-xl p-3 text-white focus:outline-none focus:border-red-600 transition"
                  />
                </div>
              </div>

              <div className="grid grid-cols-3 gap-4">
                <div>
                  <label className="block text-slate-400 uppercase tracking-wider font-semibold mb-1">Fuel Type</label>
                  <select
                    value={formData.fuel_type}
                    onChange={(e) => setFormData({ ...formData, fuel_type: e.target.value })}
                    className="w-full bg-[#14151c] border border-slate-800 rounded-xl p-3 text-white focus:outline-none focus:border-red-600 transition"
                  >
                    <option value="Petrol">Petrol</option>
                    <option value="Hybrid">Hybrid</option>
                    <option value="Diesel">Diesel</option>
                    <option value="Electric">Electric</option>
                  </select>
                </div>

                <div>
                  <label className="block text-slate-400 uppercase tracking-wider font-semibold mb-1">Transmission</label>
                  <select
                    value={formData.transmission}
                    onChange={(e) => setFormData({ ...formData, transmission: e.target.value })}
                    className="w-full bg-[#14151c] border border-slate-800 rounded-xl p-3 text-white focus:outline-none focus:border-red-600 transition"
                  >
                    <option value="Automatic">Automatic</option>
                    <option value="Manual">Manual</option>
                    <option value="CVT">CVT</option>
                  </select>
                </div>

                <div>
                  <label className="block text-slate-400 uppercase tracking-wider font-semibold mb-1">Engine CC</label>
                  <input
                    type="number"
                    value={formData.engine_capacity_cc}
                    onChange={(e) => setFormData({ ...formData, engine_capacity_cc: e.target.value })}
                    className="w-full bg-[#14151c] border border-slate-800 rounded-xl p-3 text-white focus:outline-none focus:border-red-600 transition"
                  />
                </div>
              </div>

              {/* FEATURES TAGS */}
              <div>
                <label className="block text-slate-400 uppercase tracking-wider font-semibold mb-1">
                  Features &amp; Installed Options
                </label>
                <div className="flex gap-2 mb-2">
                  <input
                    type="text"
                    placeholder="e.g. Dual Sunroof, Leather Seats..."
                    value={featureInput}
                    onChange={(e) => setFeatureInput(e.target.value)}
                    className="flex-1 bg-[#14151c] border border-slate-800 rounded-xl px-3 py-2 text-white focus:outline-none focus:border-red-600"
                  />
                  <button
                    type="button"
                    onClick={handleAddFeature}
                    className="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-white rounded-xl text-xs font-semibold"
                  >
                    Add Tag
                  </button>
                </div>

                <div className="flex flex-wrap gap-1.5">
                  {formData.features.map((feat) => (
                    <span
                      key={feat}
                      className="inline-flex items-center gap-1.5 bg-[#181a24] text-slate-300 border border-white/5 px-2.5 py-1 rounded-lg text-[11px]"
                    >
                      <span>{feat}</span>
                      <button
                        type="button"
                        onClick={() => handleRemoveFeature(feat)}
                        className="text-slate-500 hover:text-red-400"
                      >
                        <X className="w-3 h-3" />
                      </button>
                    </span>
                  ))}
                </div>
              </div>

              <div>
                <label className="block text-slate-400 uppercase tracking-wider font-semibold mb-1">Description &amp; Condition</label>
                <textarea
                  rows={3}
                  value={formData.description}
                  onChange={(e) => setFormData({ ...formData, description: e.target.value })}
                  className="w-full bg-[#14151c] border border-slate-800 rounded-xl p-3 text-white focus:outline-none focus:border-red-600 transition resize-none"
                />
              </div>

              <div className="pt-4 flex justify-end gap-3 border-t border-[#181920]">
                <button
                  type="button"
                  onClick={() => setShowModal(false)}
                  className="px-5 py-2.5 rounded-xl bg-white/5 text-slate-400 hover:bg-white/10 transition"
                >
                  Cancel
                </button>
                <button
                  type="submit"
                  disabled={uploadingPrimary || uploadingGallery}
                  className="px-6 py-2.5 rounded-xl bg-red-600 hover:bg-red-500 text-white font-bold transition shadow-lg shadow-red-600/20 disabled:opacity-50"
                >
                  {editingId ? 'Save Changes' : 'Publish Listing'}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}

    </div>
  );
}
