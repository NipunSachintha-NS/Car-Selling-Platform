'use client';

import { useState } from 'react';

interface GalleryProps {
  primaryImage: string;
  galleryImages?: string[] | null;
  title: string;
}

export default function VehicleGallery({ primaryImage, galleryImages, title }: GalleryProps) {
  const allImages = [
    primaryImage,
    ...(Array.isArray(galleryImages) ? galleryImages : []),
  ].filter(Boolean);

  const [activeImage, setActiveImage] = useState(allImages[0] || primaryImage);

  return (
    <div className="space-y-4 font-poppins">
      {/* Main Large Display Image */}
      <div className="relative h-80 sm:h-[480px] w-full rounded-3xl overflow-hidden bg-slate-900 border border-slate-200 shadow-sm">
        <img
          src={activeImage}
          alt={title}
          className="w-full h-full object-cover transition-all duration-300"
        />
        <div className="absolute inset-0 bg-gradient-to-t from-black/40 via-transparent to-transparent pointer-events-none" />
      </div>

      {/* Thumbnails Row */}
      {allImages.length > 1 && (
        <div className="flex items-center gap-3 overflow-x-auto pb-2">
          {allImages.map((img, idx) => (
            <button
              key={idx}
              onClick={() => setActiveImage(img)}
              className={`relative h-20 w-28 flex-shrink-0 rounded-2xl overflow-hidden border-2 transition-all ${
                activeImage === img
                  ? 'border-red-600 ring-2 ring-red-600/30 scale-95'
                  : 'border-slate-200 opacity-70 hover:opacity-100'
              }`}
            >
              <img src={img} alt={`Preview ${idx + 1}`} className="w-full h-full object-cover" />
            </button>
          ))}
        </div>
      )}
    </div>
  );
}