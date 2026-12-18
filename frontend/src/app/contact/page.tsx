'use client';

import { useState } from 'react';
import { apiFetch } from '@/lib/api';
import { 
  Phone, 
  Mail, 
  MapPin, 
  Clock, 
  Send, 
  CheckCircle2, 
  MessageSquare, 
  ShieldAlert,
  Headphones
} from 'lucide-react';
import BannerPhoto from '@/components/BannerPhoto';

export default function ContactPage() {
  const [formData, setFormData] = useState({
    customer_name: '',
    phone_number: '',
    email: '',
    subject: 'General Inquiry',
    message: '',
  });
  const [submitting, setSubmitting] = useState(false);
  const [submitted, setSubmitted] = useState(false);

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setSubmitting(true);

    try {
      const res = await apiFetch('/api/inquiries', {
        method: 'POST',
        body: JSON.stringify({
          customer_name: formData.customer_name,
          phone_number: formData.phone_number,
          email: formData.email,
          message: `[${formData.subject}] ${formData.message}`,
        }),
      });

      if (res.status === 201 && res.headers.get('content-type')?.includes('application/json')) {
        const result = await res.json();
        if (result.status !== 'success' || !result.data?.id) {
          throw new Error('The server did not confirm the inquiry was saved.');
        }
        setSubmitted(true);
      } else {
        const errorData = await res.json().catch(() => null);
        const validationMessage = errorData?.errors
          ? Object.values(errorData.errors).flat().join('\n')
          : errorData?.message;
        alert(validationMessage || `Failed to submit inquiry (HTTP ${res.status}).`);
      }
    } catch {
      alert('Could not reach the server. Please try WhatsApp.');
    } finally {
      setSubmitting(false);
    }
  };

  const waMessage = encodeURIComponent('Hello AutoMart team, I would like to make an inquiry.');
  const waUrl = `https://wa.me/94771234567?text=${waMessage}`;

  return (
    <main className="min-h-screen bg-background text-foreground font-sans pb-24">
      
      {/* 1. Header Banner */}
      <section className="bg-surface-section text-white py-20 lg:py-28 border-b border-border relative overflow-hidden">
        <BannerPhoto image="/images/contact/showroom-consultation" position="50% 10%" />

        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10 [text-shadow:0_2px_14px_rgb(0_0_0/0.65)]">
          <div className="max-w-3xl">
            <div className="flex items-center gap-3 mb-3">
              <div className="w-8 h-0.5 bg-red-600" />
              <span className="text-[11px] font-bold uppercase tracking-[0.25em] text-white/85">
                Customer Relations &amp; Showroom Desk
              </span>
            </div>

            <h1 className="font-display text-4xl sm:text-6xl font-black tracking-tight text-white leading-tight">
              Get in Touch<span className="text-brand">.</span>
            </h1>

            <p className="text-white/90 text-xs sm:text-sm mt-4 leading-relaxed max-w-2xl font-normal">
              Reach out to arrange a private vehicle inspection, schedule a valuation assessment, or verify vehicle document clearance with our dealership consultants.
            </p>
          </div>
        </div>
      </section>

      {/* 2. Contact Grid: Channels Info + Form */}
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-14">
        <div className="grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">
          
          {/* Left Column: Direct Info & Channels (5 cols) */}
          <div className="lg:col-span-5 space-y-6">
            
            {/* Quick WhatsApp Action Banner */}
            <div className="bg-card border border-white/10 rounded-3xl p-6 text-white relative overflow-hidden shadow-xl">
              <div className="absolute top-0 right-0 w-36 h-36 bg-emerald-600/10 rounded-full blur-3xl pointer-events-none" />
              
              <div className="flex items-center gap-2.5 text-emerald-400 text-xs font-semibold uppercase tracking-wider mb-2">
                <MessageSquare className="w-4 h-4" />
                <span>Instant Messaging</span>
              </div>
              
              <h3 className="font-display text-2xl font-bold text-white mb-2">
                Speak on WhatsApp
              </h3>
              <p className="text-xs text-muted-foreground leading-relaxed mb-6 font-light">
                Need immediate vehicle specs, additional interior photos, or test-drive reservations? Chat with our duty manager directly.
              </p>

              <a
                href={waUrl}
                target="_blank"
                rel="noopener noreferrer"
                className="w-full py-3.5 bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold uppercase tracking-wider rounded-xl transition-all shadow-lg shadow-emerald-600/30 flex items-center justify-center gap-2"
              >
                <Phone className="w-4 h-4" />
                <span>Open WhatsApp Chat</span>
              </a>
            </div>

            {/* Information Cards Grid */}
            <div className="bg-card border border-border rounded-3xl p-7 shadow-sm space-y-6">
              
              {/* Phone Line */}
              <div className="flex items-start gap-4 pb-5 border-b border-border">
                <div className="w-10 h-10 rounded-xl bg-brand/10 text-brand flex items-center justify-center flex-shrink-0">
                  <Phone className="w-5 h-5" />
                </div>
                <div>
                  <span className="text-[11px] font-bold text-muted-foreground uppercase tracking-wider block">Phone Inquiries</span>
                  <p className="text-sm font-bold text-foreground mt-0.5">+94 (11) 234 5678</p>
                  <p className="text-xs text-muted-foreground mt-0.5">+94 (77) 123 4567 (Hotline)</p>
                </div>
              </div>

              {/* Email */}
              <div className="flex items-start gap-4 pb-5 border-b border-border">
                <div className="w-10 h-10 rounded-xl bg-brand/10 text-brand flex items-center justify-center flex-shrink-0">
                  <Mail className="w-5 h-5" />
                </div>
                <div>
                  <span className="text-[11px] font-bold text-muted-foreground uppercase tracking-wider block">Official Support</span>
                  <p className="text-sm font-bold text-foreground mt-0.5">sales@automart.lk</p>
                  <p className="text-xs text-muted-foreground mt-0.5">inspections@automart.lk</p>
                </div>
              </div>

              {/* Showroom Location */}
              <div className="flex items-start gap-4 pb-5 border-b border-border">
                <div className="w-10 h-10 rounded-xl bg-brand/10 text-brand flex items-center justify-center flex-shrink-0">
                  <MapPin className="w-5 h-5" />
                </div>
                <div>
                  <span className="text-[11px] font-bold text-muted-foreground uppercase tracking-wider block">Main Showroom</span>
                  <p className="text-sm font-bold text-foreground mt-0.5">No. 245, Galle Road, Colombo 03</p>
                  <p className="text-xs text-muted-foreground mt-0.5">Western Province, Sri Lanka</p>
                </div>
              </div>

              {/* Working Hours */}
              <div className="flex items-start gap-4">
                <div className="w-10 h-10 rounded-xl bg-brand/10 text-brand flex items-center justify-center flex-shrink-0">
                  <Clock className="w-5 h-5" />
                </div>
                <div>
                  <span className="text-[11px] font-bold text-muted-foreground uppercase tracking-wider block">Working Hours</span>
                  <p className="text-xs font-semibold text-foreground/80 mt-1">Mon – Sat: 8:30 AM – 6:30 PM</p>
                  <p className="text-xs text-muted-foreground mt-0.5">Sun: 9:00 AM – 2:00 PM</p>
                </div>
              </div>

            </div>

            {/* Safety Verification Notice */}
            <div className="p-4 bg-amber-500/10 border border-amber-500/30 rounded-2xl flex items-start gap-3">
              <ShieldAlert className="w-4 h-4 text-amber-300 flex-shrink-0 mt-0.5" />
              <p className="text-[11px] text-amber-300 leading-snug">
                <strong>Buyer Security:</strong> Inspection appointments must be confirmed via official dealership contact channels before transferring vehicle earnest deposits.
              </p>
            </div>

          </div>

          {/* Right Column: Lead Submission Form (7 cols) */}
          <div className="lg:col-span-7 bg-card border border-border rounded-3xl p-8 sm:p-10 shadow-sm">
            <div className="flex items-center gap-2 text-brand mb-2">
              <Headphones className="w-4 h-4" />
              <span className="text-xs font-bold uppercase tracking-wider">Leave a Message</span>
            </div>
            
            <h2 className="font-display text-2xl sm:text-3xl font-bold text-foreground mb-2">
              Send Your Inquiry
            </h2>
            <p className="text-xs text-muted-foreground mb-8 leading-relaxed">
              Fill in your specifications below and a client advisor will contact you within 2 hours.
            </p>

            {submitted ? (
              <div className="py-12 px-6 bg-emerald-500/10 border border-emerald-500/30 rounded-2xl text-center space-y-3">
                <CheckCircle2 className="w-12 h-12 text-emerald-400 mx-auto" />
                <h3 className="font-display text-xl font-bold text-emerald-400">Inquiry Received Successfully</h3>
                <p className="text-xs text-emerald-400 max-w-md mx-auto">
                  Thank you, {formData.customer_name}. Our dealership team has received your message and will reach out to your phone number shortly.
                </p>
                <button
                  onClick={() => {
                    setSubmitted(false);
                    setFormData({
                      customer_name: '',
                      phone_number: '',
                      email: '',
                      subject: 'General Inquiry',
                      message: '',
                    });
                  }}
                  className="mt-4 px-5 py-2.5 bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold rounded-xl transition"
                >
                  Send Another Inquiry
                </button>
              </div>
            ) : (
              <form onSubmit={handleSubmit} className="space-y-4">
                <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                  <div>
                    <label className="block text-[11px] font-semibold text-muted-foreground uppercase tracking-wider mb-1.5">
                      Full Name *
                    </label>
                    <input
                      type="text"
                      required
                      value={formData.customer_name}
                      onChange={(e) => setFormData({ ...formData, customer_name: e.target.value })}
                      placeholder="e.g. Ruwan Wickramasinghe"
                      className="w-full bg-muted border border-border rounded-xl px-3.5 py-3 text-xs font-medium text-foreground focus:outline-none focus:border-red-600 transition"
                    />
                  </div>

                  <div>
                    <label className="block text-[11px] font-semibold text-muted-foreground uppercase tracking-wider mb-1.5">
                      Phone Number *
                    </label>
                    <input
                      type="tel"
                      required
                      value={formData.phone_number}
                      onChange={(e) => setFormData({ ...formData, phone_number: e.target.value })}
                      placeholder="077 123 4567"
                      className="w-full bg-muted border border-border rounded-xl px-3.5 py-3 text-xs font-medium text-foreground focus:outline-none focus:border-red-600 transition"
                    />
                  </div>
                </div>

                <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                  <div>
                    <label className="block text-[11px] font-semibold text-muted-foreground uppercase tracking-wider mb-1.5">
                      Email Address
                    </label>
                    <input
                      type="email"
                      value={formData.email}
                      onChange={(e) => setFormData({ ...formData, email: e.target.value })}
                      placeholder="name@domain.com"
                      className="w-full bg-muted border border-border rounded-xl px-3.5 py-3 text-xs font-medium text-foreground focus:outline-none focus:border-red-600 transition"
                    />
                  </div>

                  <div>
                    <label className="block text-[11px] font-semibold text-muted-foreground uppercase tracking-wider mb-1.5">
                      Subject
                    </label>
                    <select
                      value={formData.subject}
                      onChange={(e) => setFormData({ ...formData, subject: e.target.value })}
                      className="w-full bg-muted border border-border rounded-xl px-3.5 py-3 text-xs font-medium text-foreground focus:outline-none focus:border-red-600 transition"
                    >
                      <option value="General Inquiry">General Inquiry</option>
                      <option value="Vehicle Inspection">Vehicle Inspection Request</option>
                      <option value="Sell My Vehicle">List / Sell My Car</option>
                      <option value="Leasing & Finance">Leasing &amp; Finance Guidance</option>
                      <option value="RMV Documentation">RMV Document Transfer</option>
                    </select>
                  </div>
                </div>

                <div>
                  <label className="block text-[11px] font-semibold text-muted-foreground uppercase tracking-wider mb-1.5">
                    Your Requirements / Message *
                  </label>
                  <textarea
                    rows={5}
                    required
                    value={formData.message}
                    onChange={(e) => setFormData({ ...formData, message: e.target.value })}
                    placeholder="Tell us about the vehicle you wish to inspect, your approximate budget, or preferred inspection dates..."
                    className="w-full bg-muted border border-border rounded-xl p-3.5 text-xs font-medium text-foreground focus:outline-none focus:border-red-600 transition resize-none"
                  />
                </div>

                <button
                  type="submit"
                  disabled={submitting}
                  className="w-full py-4 bg-gradient-to-r from-red-600 to-red-500 hover:from-red-500 hover:to-red-600 disabled:opacity-50 text-white text-xs font-bold uppercase tracking-widest rounded-xl transition shadow-lg shadow-red-600/30 flex items-center justify-center gap-2"
                >
                  <Send className="w-4 h-4" />
                  <span>{submitting ? 'Transmitting...' : 'Submit Inquiry'}</span>
                </button>
              </form>
            )}

          </div>

        </div>
      </div>
    </main>
  );
}
