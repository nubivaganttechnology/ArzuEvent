import React from 'react';
import { MessageCircle } from 'lucide-react';
import { useSiteData } from '../context/SiteDataContext';

export default function WhatsAppButton() {
  const { companyInfo } = useSiteData();
  const whatsappUrl = `https://wa.me/${companyInfo.whatsapp}?text=${encodeURIComponent(
    "Hello ARZU EVENT! I'd like to inquire about event management services."
  )}`;

  return (
    <a
      href={whatsappUrl}
      target="_blank"
      rel="noopener noreferrer"
      aria-label="Chat on WhatsApp"
      className="fixed bottom-4 right-4 sm:bottom-5 sm:right-5 z-40 w-12 h-12 bg-emerald-600 hover:bg-emerald-500 text-white rounded-full shadow-lg hover:shadow-xl transition-all duration-300 hover:scale-105 flex items-center justify-center group"
    >
      <MessageCircle className="w-5 h-5 text-white" />
      
      {/* Subtle tooltip appearing on desktop hover only, without blocking content */}
      <span className="absolute right-14 bg-charcoal-900 text-white text-[11px] font-semibold px-2.5 py-1 rounded-lg opacity-0 group-hover:opacity-100 transition-opacity whitespace-nowrap shadow-md pointer-events-none hidden sm:block">
        Chat with us
      </span>
    </a>
  );
}
