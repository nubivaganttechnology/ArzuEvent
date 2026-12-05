import React, { useState, useEffect } from 'react';
import { X, ExternalLink, Loader2, Play } from 'lucide-react';

export default function VideoModal({ videoId, title, onClose }) {
  const [loading, setLoading] = useState(true);

  // Safety timer: ensure loading indicator auto-dismisses after 1.5s max
  useEffect(() => {
    const timer = setTimeout(() => {
      setLoading(false);
    }, 1500);
    return () => clearTimeout(timer);
  }, []);

  if (!videoId) return null;

  const youtubeUrl = `https://www.youtube.com/watch?v=${videoId}`;
  const embedUrl = `https://www.youtube-nocookie.com/embed/${videoId}?autoplay=1&enablejsapi=1&rel=0`;

  return (
    <div 
      role="dialog"
      aria-modal="true"
      aria-label={title || "Event Film Highlight"}
      onClick={onClose}
      className="fixed inset-0 z-50 bg-black/90 backdrop-blur-md flex items-center justify-center p-3 sm:p-6 animate-fadeIn"
    >
      <div 
        onClick={(e) => e.stopPropagation()} 
        className="relative w-full max-w-4xl bg-charcoal-950 rounded-2xl overflow-hidden shadow-2xl border border-champagne-300/40 flex flex-col"
      >
        {/* Modal Top Bar */}
        <div className="flex items-center justify-between px-4 sm:px-6 py-3 bg-charcoal-900 border-b border-slate-800 text-white">
          <div className="flex items-center gap-2 truncate pr-2 min-w-0">
            <span className="w-2 h-2 rounded-full bg-red-500 animate-pulse shrink-0"></span>
            <h4 className="font-serif text-xs sm:text-sm font-bold truncate text-white">
              {title || "Event Film Highlight"}
            </h4>
          </div>

          <div className="flex items-center gap-2 sm:gap-3 shrink-0">
            <a
              href={youtubeUrl}
              target="_blank"
              rel="noopener noreferrer"
              className="inline-flex items-center gap-1.5 px-2.5 sm:px-3 py-1.5 rounded-lg bg-gold-600 hover:bg-gold-500 text-slate-950 font-bold text-xs uppercase tracking-wider transition-colors shadow-sm"
              title="Open video on YouTube"
            >
              <span className="hidden sm:inline">Watch on YouTube</span>
              <span className="sm:hidden">YouTube</span>
              <ExternalLink className="w-3.5 h-3.5" />
            </a>

            <button
              onClick={onClose}
              className="p-2 rounded-lg bg-charcoal-800 hover:bg-slate-700 text-white transition-colors"
              aria-label="Close video dialog"
            >
              <X className="w-4 h-4" />
            </button>
          </div>
        </div>

        {/* Video Player Container */}
        <div className="relative aspect-video bg-black flex items-center justify-center">
          
          {/* Non-blocking subtle loading badge */}
          {loading && (
            <div className="absolute top-4 left-4 z-20 flex items-center gap-2 px-3 py-1 rounded-full bg-black/80 text-gold-400 text-xs font-medium backdrop-blur-sm pointer-events-none">
              <Loader2 className="w-3.5 h-3.5 animate-spin" />
              <span>Loading stream...</span>
            </div>
          )}

          <iframe
            src={embedUrl}
            title={title || "Event Film"}
            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
            allowFullScreen
            onLoad={() => setLoading(false)}
            className="w-full h-full border-0 relative z-10"
          />

        </div>

        {/* Modal Bottom Bar with Direct Fallback Action */}
        <div className="px-4 py-2.5 bg-charcoal-900 border-t border-slate-800/80 flex flex-wrap items-center justify-between gap-2 text-[11px] text-stone-300">
          <span>Streaming in 1080p / 4K. Browser blocking autoplay?</span>
          <a
            href={youtubeUrl}
            target="_blank"
            rel="noopener noreferrer"
            className="text-gold-400 hover:text-gold-300 font-semibold inline-flex items-center gap-1 underline underline-offset-2"
          >
            <Play className="w-3 h-3 fill-gold-400" />
            <span>Launch directly in YouTube app</span>
          </a>
        </div>

      </div>
    </div>
  );
}
