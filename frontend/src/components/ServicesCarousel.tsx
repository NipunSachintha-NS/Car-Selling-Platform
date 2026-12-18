'use client';

import { useState } from 'react';
import Link from 'next/link';
import { ChevronLeft, ChevronRight } from 'lucide-react';

interface ServiceItem {
  id: string;
  title: string;
  paragraphs: string[];
  image: string;
}

const servicesData: ServiceItem[] = [
  {
    id: '01',
    title: 'Vehicle Sales & Brokerage',
    paragraphs: [
      'We facilitate seamless, transparent transactions between verified vehicle sellers and qualified buyers across the island.',
      'Our dedicated sales team handles physical staging, buyer qualification, and escrow coordination to guarantee secure transactions.'
    ],
    image: 'https://images.unsplash.com/photo-1549399542-7e3f8b79c341?auto=format&fit=crop&w=1200&q=80',
  },
  {
    id: '02',
    title: 'Multi-Point Inspection',
    paragraphs: [
      'Comprehensive 180-point vehicle health diagnosis executed by certified automotive engineers before any vehicle is approved.',
      'Includes chassis alignment checks, computerized engine diagnostics, hybrid cell performance health, and true mileage verification.'
    ],
    image: 'https://images.unsplash.com/photo-1771340012378-3c86cb649193?auto=format&fit=crop&w=1200&q=80',
  },
  {
    id: '03',
    title: 'Vehicle Insurance',
    paragraphs: [
      'It is the duty of the Assured and their agents, in all cases to take such measures as be reasonable for the purpose of averting or minimizing a loss and to ensure that all rights against carriers, bailees or other third parties are properly preserved and exercised.',
      'To claim immediately on the carriers, port authorities or other bailees for any missing packages. In no circumstances except under written protest to give clean receipts where goods are in doubtful condition.'
    ],
    image: 'https://images.unsplash.com/photo-1450133064473-71024230f91b?auto=format&fit=crop&w=1200&q=80',
  },
  {
    id: '04',
    title: 'Leasing & Financing',
    paragraphs: [
      'Tailored automotive credit facilities through leading commercial banking partners with preferential interest rates.',
      'Fast-track documentation processing and same-day credit approval facilities for brand new and registered vehicles.'
    ],
    image: 'https://images.unsplash.com/photo-1554224155-8d04cb21cd6c?auto=format&fit=crop&w=1200&q=80',
  },
  {
    id: '05',
    title: 'Ownership Transfer (RMV)',
    paragraphs: [
      'Complete end-to-end processing of Department of Motor Traffic (RMV) ownership transfers and title clearings.',
      'We verify vehicle identity cards (VIC), past mortgage endorsements, and eliminate bureaucratic delays on your behalf.'
    ],
    image: 'https://images.unsplash.com/photo-1454165804606-c3d57bc86b40?auto=format&fit=crop&w=1200&q=80',
  },
  {
    id: '06',
    title: 'Vehicle Valuation',
    paragraphs: [
      'Accurate, data-driven fair-market valuation assessments reflecting actual current Sri Lankan market supply and auction metrics.',
      'Used and trusted by financial institutions, insurance underwriters, and corporate vehicle fleet managers.'
    ],
    image: 'https://images.unsplash.com/photo-1551836022-d5d88e9218df?auto=format&fit=crop&w=1200&q=80',
  },
  {
    id: '07',
    title: 'Battery & Hybrid Care',
    paragraphs: [
      'Specialized health testing and reconditioning services for Japanese hybrid and fully electric vehicle traction battery packs.',
      'Individual cell voltage resistance diagnostics and high-voltage inverter coolant servicing.'
    ],
    image: 'https://images.unsplash.com/photo-1563720223185-11003d516935?auto=format&fit=crop&w=1200&q=80',
  },
  {
    id: '08',
    title: 'Warranty Protection',
    paragraphs: [
      'Extended bumper-to-bumper mechanical breakdown warranty packages covering engine, gearbox, and hybrid motor units.',
      'Comprehensive 24/7 roadside assistance coverage with nationwide towing and on-site repair support.'
    ],
    image: 'https://images.unsplash.com/photo-1580273916550-e323be2ae537?auto=format&fit=crop&w=1200&q=80',
  },
];

export default function ServicesCarousel() {
  const [currentIndex, setCurrentIndex] = useState(2); // Defaults to "03 / 08 Vehicle Insurance" as in photo

  const current = servicesData[currentIndex];
  const total = servicesData.length;

  const handlePrev = () => {
    setCurrentIndex((prev) => (prev === 0 ? total - 1 : prev - 1));
  };

  const handleNext = () => {
    setCurrentIndex((prev) => (prev === total - 1 ? 0 : prev + 1));
  };

  return (
    <section id="services" className="bg-surface-section text-white py-24 px-4 sm:px-6 lg:px-8 relative overflow-hidden font-sans scroll-mt-10">
      
      {/* Background glow accents matching the reference image */}
      <div className="absolute top-1/2 left-0 -translate-y-1/2 w-96 h-96 bg-red-600/10 rounded-full blur-[120px] pointer-events-none" />
      <div className="absolute top-1/2 right-0 -translate-y-1/2 w-96 h-96 bg-red-600/10 rounded-full blur-[120px] pointer-events-none" />

      <div className="max-w-6xl mx-auto relative z-10">
        
        {/* Section Header with Red Underline */}
        <div className="mb-12">
          <h2 className="font-display text-4xl sm:text-5xl font-black text-white tracking-tight">
            Our Services
          </h2>
          <div className="w-16 h-1.5 bg-red-600 mt-3 rounded-full" />
        </div>

        {/* 2-Column Showcase Grid */}
        <div className="grid grid-cols-1 lg:grid-cols-2 gap-8 items-stretch">
          
          {/* Left Column: Glassmorphic Content Card */}
          <div className="bg-surface-raised border border-white/10 rounded-[2rem] p-8 sm:p-12 flex flex-col justify-between shadow-2xl backdrop-blur-md">
            <div>
              <h3 className="font-display text-2xl sm:text-3xl font-bold text-center text-white mb-8 tracking-wide">
                {current.title}
              </h3>

              <div className="space-y-6 text-slate-300 text-xs sm:text-[13px] leading-relaxed font-light text-justify">
                {current.paragraphs.map((p, i) => (
                  <p key={i}>{p}</p>
                ))}
              </div>
            </div>

            <div className="pt-10 space-y-6">
              {/* Pagination Dots */}
              <div className="flex items-center justify-center gap-2">
                {servicesData.map((_, i) => (
                  <button
                    key={i}
                    onClick={() => setCurrentIndex(i)}
                    aria-label={`Go to slide ${i + 1}`}
                    className={`transition-all duration-300 rounded-full ${
                      i === currentIndex
                        ? 'w-6 h-2 bg-red-600'
                        : 'w-2 h-2 bg-slate-600 hover:bg-slate-400'
                    }`}
                  />
                ))}
              </div>

              {/* Red Gradient Explore Button */}
              <Link
                href="/contact"
                className="w-full py-4 bg-gradient-to-r from-red-600 to-red-500 hover:from-red-500 hover:to-red-600 text-white text-xs font-bold uppercase tracking-widest rounded-2xl text-center block transition-all shadow-lg shadow-red-600/30 hover:shadow-red-600/50"
              >
                Explore More
              </Link>
            </div>
          </div>

          {/* Right Column: Image Preview Card with Arrow Controls & Counter */}
          <div className="relative rounded-[2rem] overflow-hidden min-h-[380px] lg:min-h-[500px] border border-white/10 shadow-2xl bg-muted group">
            <img
              src={current.image}
              alt={current.title}
              className="w-full h-full object-cover transition-transform duration-700 ease-out group-hover:scale-105"
            />
            
            {/* Subtle dark vignette overlay */}
            <div className="absolute inset-0 bg-gradient-to-t from-black/60 via-transparent to-black/20 pointer-events-none" />

            {/* Left Chevron Button */}
            <button
              onClick={handlePrev}
              aria-label="Previous Service"
              className="absolute left-4 top-1/2 -translate-y-1/2 w-11 h-11 rounded-full bg-black/60 hover:bg-black/90 text-white backdrop-blur-md flex items-center justify-center transition-all border border-white/10 hover:scale-110 active:scale-95"
            >
              <ChevronLeft className="w-5 h-5" />
            </button>

            {/* Right Chevron Button */}
            <button
              onClick={handleNext}
              aria-label="Next Service"
              className="absolute right-4 top-1/2 -translate-y-1/2 w-11 h-11 rounded-full bg-black/60 hover:bg-black/90 text-white backdrop-blur-md flex items-center justify-center transition-all border border-white/10 hover:scale-110 active:scale-95"
            >
              <ChevronRight className="w-5 h-5" />
            </button>

            {/* Slide Index Counter Pill (e.g. 03 / 08) */}
            <div className="absolute bottom-6 left-1/2 -translate-x-1/2 bg-black/75 backdrop-blur-md border border-white/10 px-5 py-2 rounded-2xl text-white font-sans font-medium text-sm tracking-widest shadow-lg">
              <span className="font-bold text-white">{(currentIndex + 1).toString().padStart(2, '0')}</span>
              <span className="text-muted-foreground mx-2">/</span>
              <span className="text-muted-foreground">{total.toString().padStart(2, '0')}</span>
            </div>
          </div>

        </div>
      </div>
    </section>
  );
}