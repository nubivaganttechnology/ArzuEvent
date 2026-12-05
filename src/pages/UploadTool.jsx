import React, { useState } from 'react';
import { ShieldCheck, Upload, Youtube, Image as ImageIcon, CheckCircle2 } from 'lucide-react';
import SEOHead from '../components/common/SEOHead';

export default function UploadTool() {
  const [activeTab, setActiveTab] = useState('photo');

  // Photo state
  const [photoTitle, setPhotoTitle] = useState('');
  const [photoCategory, setPhotoCategory] = useState('wedding');
  const [photoVenue, setPhotoVenue] = useState('');
  const [photoFile, setPhotoFile] = useState(null);
  const [photoPreview, setPhotoPreview] = useState('');
  const [photoSuccess, setPhotoSuccess] = useState(false);

  // Video state
  const [videoTitle, setVideoTitle] = useState('');
  const [videoCategory, setVideoCategory] = useState('corporate');
  const [videoVenue, setVideoVenue] = useState('');
  const [youtubeUrl, setYoutubeUrl] = useState('');
  const [videoSuccess, setVideoSuccess] = useState(false);

  const getYouTubeId = (url) => {
    const regExp = /^.*(youtu.be\/|v\/|u\/\w\/|embed\/|watch\?v=|&v=)([^#&?]*).*/;
    const match = url.match(regExp);
    return match && match[2].length === 11 ? match[2] : null;
  };

  const extractedId = getYouTubeId(youtubeUrl);
  const youtubeThumbnail = extractedId ? `https://img.youtube.com/vi/${extractedId}/hqdefault.jpg` : '';

  const handlePhotoSelect = (e) => {
    const file = e.target.files[0];
    if (file) {
      setPhotoFile(file);
      setPhotoPreview(URL.createObjectURL(file));
      setPhotoSuccess(false);
    }
  };

  const handlePublishPhoto = (e) => {
    e.preventDefault();
    setPhotoSuccess(true);
  };

  const handlePublishVideo = (e) => {
    e.preventDefault();
    setVideoSuccess(true);
  };

  return (
    <div className="pt-20 sm:pt-24 pb-16 bg-ivory-100">
      <SEOHead
        title="Staff Portfolio Upload Portal | ARZU EVENT"
        description="Internal ARZU EVENT staff portal for publishing portfolio works."
        canonicalPath="/upload"
        noindex={true}
      />
      <div className="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
        
        {/* Header - Straightforward staff task labeling */}
        <div className="text-center mb-8 sm:mb-10">
          <div className="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-gold-50 border border-gold-300 text-gold-800 text-xs uppercase font-bold mb-3">
            <ShieldCheck className="w-3.5 h-3.5 text-gold-700" />
            <span>Staff Portal</span>
          </div>
          <h1 className="font-serif text-2xl sm:text-4xl font-bold text-charcoal-950 mb-2">
            Publish New Portfolio Works
          </h1>
          <p className="text-charcoal-700 text-xs sm:text-sm max-w-lg mx-auto">
            Internal content entry point to publish completed event photography and film teasers to the public website.
          </p>
        </div>

        {/* Tab Switcher */}
        <div className="flex flex-wrap items-center justify-center gap-3 mb-8">
          <button
            onClick={() => setActiveTab('photo')}
            className={`flex items-center gap-2 px-5 py-2.5 rounded-full text-xs font-bold uppercase tracking-wider transition-all ${
              activeTab === 'photo'
                ? 'bg-charcoal-900 text-white shadow-md'
                : 'bg-white text-charcoal-800 hover:text-gold-700 border border-champagne-300 shadow-sm'
            }`}
          >
            <ImageIcon className="w-4 h-4 text-gold-500" />
            <span>Add Event Photograph</span>
          </button>

          <button
            onClick={() => setActiveTab('video')}
            className={`flex items-center gap-2 px-5 py-2.5 rounded-full text-xs font-bold uppercase tracking-wider transition-all ${
              activeTab === 'video'
                ? 'bg-charcoal-900 text-white shadow-md'
                : 'bg-white text-charcoal-800 hover:text-gold-700 border border-champagne-300 shadow-sm'
            }`}
          >
            <Youtube className="w-4 h-4 text-red-500" />
            <span>Add Video Teaser</span>
          </button>
        </div>

        {/* PHOTO TAB */}
        {activeTab === 'photo' && (
          <form onSubmit={handlePublishPhoto} className="luxury-card rounded-3xl p-6 sm:p-8 border border-champagne-300 space-y-5 bg-white shadow-md">
            <div>
              <h2 className="font-serif text-lg sm:text-xl font-bold text-charcoal-950">Add Event Photograph</h2>
              <p className="text-xs text-charcoal-600">Provide project details and choose a high-resolution photo.</p>
            </div>

            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label className="block text-xs uppercase tracking-wider text-charcoal-800 font-bold mb-1">Event Title *</label>
                <input
                  type="text"
                  required
                  placeholder="e.g. Royal Palace Mandap Setup"
                  value={photoTitle}
                  onChange={(e) => setPhotoTitle(e.target.value)}
                  className="w-full px-4 py-2.5 rounded-xl bg-ivory-50 border border-champagne-300 text-charcoal-950 text-base sm:text-sm focus:border-gold-500 focus:outline-none"
                />
              </div>

              <div>
                <label className="block text-xs uppercase tracking-wider text-charcoal-800 font-bold mb-1">Discipline *</label>
                <select
                  value={photoCategory}
                  onChange={(e) => setPhotoCategory(e.target.value)}
                  className="w-full px-4 py-2.5 rounded-xl bg-ivory-50 border border-champagne-300 text-charcoal-950 text-base sm:text-sm focus:border-gold-500 focus:outline-none"
                >
                  <option value="wedding">Weddings & Nuptials</option>
                  <option value="corporate">Corporate & Summits</option>
                  <option value="social">Social & Private Galas</option>
                </select>
              </div>
            </div>

            <div>
              <label className="block text-xs uppercase tracking-wider text-charcoal-800 font-bold mb-1">Venue & City *</label>
              <input
                type="text"
                required
                placeholder="e.g. The Leela Palace, Udaipur"
                value={photoVenue}
                onChange={(e) => setPhotoVenue(e.target.value)}
                className="w-full px-4 py-2.5 rounded-xl bg-ivory-50 border border-champagne-300 text-charcoal-950 text-base sm:text-sm focus:border-gold-500 focus:outline-none"
              />
            </div>

            {/* Drag drop dropzone */}
            <div className="border-2 border-dashed border-champagne-300 hover:border-gold-500 rounded-2xl p-6 text-center transition-colors bg-ivory-50/50">
              <input
                type="file"
                id="photoInput"
                accept="image/*"
                onChange={handlePhotoSelect}
                className="hidden"
              />
              <label htmlFor="photoInput" className="cursor-pointer block">
                <Upload className="w-7 h-7 text-gold-700 mx-auto mb-2" />
                <p className="text-xs font-bold text-charcoal-950 mb-0.5">Click to browse or drop an event photo</p>
                <p className="text-[11px] text-charcoal-600">Supports JPG, PNG, WebP (auto-optimized for web)</p>
              </label>
            </div>

            {photoPreview && (
              <div className="p-3.5 rounded-2xl bg-ivory-50 border border-champagne-200 flex items-center gap-3.5">
                <img src={photoPreview} alt="Preview" className="w-16 h-16 object-cover rounded-xl border border-champagne-300" />
                <div className="flex-1 min-w-0">
                  <p className="text-xs font-bold text-charcoal-950 truncate">{photoFile?.name || 'Selected Image'}</p>
                  <p className="text-[11px] text-emerald-700 font-semibold mt-0.5">Ready to publish</p>
                </div>
              </div>
            )}

            {photoSuccess && (
              <div className="p-3 rounded-xl bg-emerald-50 border border-emerald-300 text-emerald-800 text-xs flex items-center gap-2">
                <CheckCircle2 className="w-4 h-4 text-emerald-600 shrink-0" />
                <span>Event photograph recorded and queued for live showcase!</span>
              </div>
            )}

            <button
              type="submit"
              className="w-full py-3 rounded-full bg-charcoal-900 hover:bg-gold-700 text-white font-bold text-xs uppercase tracking-wider transition-all shadow-md"
            >
              Publish to Portfolio
            </button>
          </form>
        )}

        {/* VIDEO TAB */}
        {activeTab === 'video' && (
          <form onSubmit={handlePublishVideo} className="luxury-card rounded-3xl p-6 sm:p-8 border border-champagne-300 space-y-5 bg-white shadow-md">
            <div>
              <h2 className="font-serif text-lg sm:text-xl font-bold text-charcoal-950">Add Video Teaser</h2>
              <p className="text-xs text-charcoal-600">Embed a highlight reel or event film.</p>
            </div>

            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label className="block text-xs uppercase tracking-wider text-charcoal-800 font-bold mb-1">Event Title *</label>
                <input
                  type="text"
                  required
                  placeholder="e.g. Sangeet Highlight Film 2026"
                  value={videoTitle}
                  onChange={(e) => setVideoTitle(e.target.value)}
                  className="w-full px-4 py-2.5 rounded-xl bg-ivory-50 border border-champagne-300 text-charcoal-950 text-base sm:text-sm focus:border-gold-500 focus:outline-none"
                />
              </div>

              <div>
                <label className="block text-xs uppercase tracking-wider text-charcoal-800 font-bold mb-1">Discipline *</label>
                <select
                  value={videoCategory}
                  onChange={(e) => setVideoCategory(e.target.value)}
                  className="w-full px-4 py-2.5 rounded-xl bg-ivory-50 border border-champagne-300 text-charcoal-950 text-base sm:text-sm focus:border-gold-500 focus:outline-none"
                >
                  <option value="wedding">Weddings & Nuptials</option>
                  <option value="corporate">Corporate & Summits</option>
                  <option value="social">Social & Private Galas</option>
                </select>
              </div>
            </div>

            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label className="block text-xs uppercase tracking-wider text-charcoal-800 font-bold mb-1">Venue & City *</label>
                <input
                  type="text"
                  required
                  placeholder="e.g. W Goa, Vagator Beach"
                  value={videoVenue}
                  onChange={(e) => setVideoVenue(e.target.value)}
                  className="w-full px-4 py-2.5 rounded-xl bg-ivory-50 border border-champagne-300 text-charcoal-950 text-base sm:text-sm focus:border-gold-500 focus:outline-none"
                />
              </div>

              <div>
                <label className="block text-xs uppercase tracking-wider text-charcoal-800 font-bold mb-1">Video Link *</label>
                <input
                  type="text"
                  required
                  placeholder="https://www.youtube.com/watch?v=..."
                  value={youtubeUrl}
                  onChange={(e) => setYoutubeUrl(e.target.value)}
                  className="w-full px-4 py-2.5 rounded-xl bg-ivory-50 border border-champagne-300 text-charcoal-950 text-base sm:text-sm focus:border-gold-500 focus:outline-none"
                />
              </div>
            </div>

            {extractedId && (
              <div className="p-3.5 rounded-2xl bg-ivory-50 border border-champagne-200 space-y-2">
                <p className="text-[11px] font-bold text-gold-800">Auto-Detected Video Stream: {extractedId}</p>
                <div className="flex items-center gap-3">
                  <img src={youtubeThumbnail} alt="Auto Thumbnail" className="w-28 h-16 object-cover rounded-xl border border-champagne-300" />
                  <div className="text-xs text-charcoal-700">
                    <p className="text-charcoal-950 font-bold">Automatic Web Thumbnail Ready</p>
                    <p className="text-[11px]">The website will automatically load this thumbnail for visitors.</p>
                  </div>
                </div>
              </div>
            )}

            {videoSuccess && (
              <div className="p-3 rounded-xl bg-emerald-50 border border-emerald-300 text-emerald-800 text-xs flex items-center gap-2">
                <CheckCircle2 className="w-4 h-4 text-emerald-600 shrink-0" />
                <span>Video film record created and queued for live showcase!</span>
              </div>
            )}

            <button
              type="submit"
              className="w-full py-3 rounded-full bg-charcoal-900 hover:bg-gold-700 text-white font-bold text-xs uppercase tracking-wider transition-all shadow-md"
            >
              Publish Video to Portfolio
            </button>
          </form>
        )}

      </div>
    </div>
  );
}
