import React, { useState, useEffect, useCallback, useRef } from 'react';
import { X, ArrowUpRight, CheckCircle2, Sparkles, ShieldCheck, Clock, Compass, MessageCircle, RefreshCw } from 'lucide-react';
import { submitInquiry, fetchInquiryChallenge } from '../../api/client';
import { useSiteData } from '../../context/SiteDataContext';

export default function QuoteModal({ isOpen, defaultCategory = '', onClose }) {
  const { companyInfo, services } = useSiteData();
  const [formData, setFormData] = useState({
    name: '',
    email: '',
    phone: '',
    eventType: defaultCategory || '',
    eventDate: '',
    guestCount: '',
    venueCity: '',
    message: '',
    website_hp: '',
    challenge_answer: ''
  });
  const [challenge, setChallenge] = useState({ question: '', token: '' });
  const [submitting, setSubmitting] = useState(false);
  const [submitted, setSubmitted] = useState(false);
  const [submitError, setSubmitError] = useState('');
  const openedAtRef = useRef(0);
  const firstInputAtRef = useRef(0);
  const touchedFieldsRef = useRef(new Set());

  const loadChallenge = useCallback(async () => {
    const ch = await fetchInquiryChallenge();
    if (ch) {
      setChallenge(ch);
      setFormData((prev) => ({ ...prev, challenge_answer: '' }));
    }
  }, []);

  useEffect(() => {
    if (isOpen) {
      openedAtRef.current = Date.now();
      firstInputAtRef.current = 0;
      touchedFieldsRef.current = new Set();
      loadChallenge();
    }
  }, [isOpen, loadChallenge]);

  useEffect(() => {
    if (defaultCategory) {
      setFormData((prev) => ({ ...prev, eventType: defaultCategory }));
    }
  }, [defaultCategory]);

  if (!isOpen) return null;

  const handleChange = (e) => {
    const { name, value } = e.target;
    if (!firstInputAtRef.current) {
      firstInputAtRef.current = Date.now();
    }
    if (name !== 'website_hp') {
      touchedFieldsRef.current.add(name);
    }
    const nextValue = name === 'phone' ? value.replace(/\D/g, '').slice(0, 10) : value;
    setFormData((prev) => ({ ...prev, [name]: nextValue }));
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    const trimmedName = formData.name.trim();
    const phoneDigits = formData.phone.replace(/\D/g, '');
    const nowMs = Date.now();
    if (trimmedName.length < 2 || /\d/.test(trimmedName)) {
      setSubmitError('Please enter a valid full name (letters only).');
      return;
    }
    if (phoneDigits.length !== 10) {
      setSubmitError('Contact number must be exactly 10 digits.');
      return;
    }
    if (formData.message.trim() && /^\d+$/.test(formData.message.trim())) {
      setSubmitError('Please describe your event requirements in words.');
      return;
    }
    if (!challenge.token || !formData.challenge_answer.trim()) {
      setSubmitError('Please answer the security check question.');
      return;
    }
    if ((nowMs - openedAtRef.current) < 5000 || !firstInputAtRef.current || (nowMs - firstInputAtRef.current) < 1500) {
      setSubmitError('Please take a few seconds to review your details before submitting.');
      return;
    }

    setSubmitting(true);
    setSubmitError('');
    try {
      const res = await submitInquiry({
        ...formData,
        phone: phoneDigits,
        challenge_token: challenge.token,
        form_open_ms: openedAtRef.current,
        first_input_ms: firstInputAtRef.current,
        submit_ms: nowMs,
        fields_touched: touchedFieldsRef.current.size,
        eventDate: formData.eventDate || 'Flexible / To be decided',
        guestCount: formData.guestCount || 'Discussed in briefing',
        budgetRange: 'Custom Proposal'
      });
      if (res && res.success) {
        setSubmitted(true);
      } else {
        setSubmitError(res?.message || 'Could not submit inquiry. Please check details or WhatsApp us.');
        loadChallenge();
      }
    } catch (err) {
      setSubmitError('Unable to reach server. Please WhatsApp or call us directly.');
      loadChallenge();
    }
    setSubmitting(false);
  };

  const handleResetAndClose = () => {
    setSubmitted(false);
    setFormData({
      name: '',
      email: '',
      phone: '',
      eventType: '',
      eventDate: '',
      guestCount: '',
      venueCity: '',
      message: '',
      website_hp: '',
      challenge_answer: ''
    });
    onClose();
  };

  return (
    <div
      role="dialog"
      aria-modal="true"
      aria-labelledby="quote-modal-title"
      className="fixed inset-0 z-50 flex items-start md:items-center justify-center p-3 sm:p-6 bg-black/85 backdrop-blur-md animate-fadeIn overflow-y-auto"
      onClick={handleResetAndClose}
    >
      <div
        className="relative w-full max-w-4xl rounded-3xl overflow-hidden bg-charcoal-950 border border-gold-400/30 shadow-2xl grid grid-cols-1 md:grid-cols-12 my-auto"
        onClick={(e) => e.stopPropagation()}
      >
        {/* Close Button */}
        <button
          onClick={handleResetAndClose}
          aria-label="Close Quote Modal"
          className="absolute top-3.5 right-3.5 sm:top-4 sm:right-4 z-20 w-10 h-10 rounded-full bg-black/60 hover:bg-gold-500 text-slate-200 hover:text-white border border-white/15 flex items-center justify-center transition-all"
        >
          <X className="w-4 h-4" />
        </button>

        {/* Left Column: Agency Brief Form */}
        <div className="md:col-span-7 p-6 sm:p-9 bg-charcoal-950 relative z-10">
          {submitted ? (
            <div className="py-12 text-center space-y-4 animate-fadeUp">
              <div className="w-14 h-14 rounded-full bg-emerald-500/15 border border-emerald-400/40 text-emerald-400 flex items-center justify-center mx-auto">
                <CheckCircle2 className="w-7 h-7" />
              </div>
              <h3 className="font-serif text-2xl sm:text-3xl font-bold text-white">
                Brief Received with Honor
              </h3>
              <p className="text-sm text-slate-300 max-w-sm mx-auto leading-relaxed">
                Thank you, <span className="text-gold-300 font-semibold">{formData.name}</span>. Our senior production director will review your brief and reach out on <span className="text-gold-300 font-semibold">{formData.phone}</span> within 24 hours.
              </p>
              <button
                onClick={handleResetAndClose}
                className="mt-4 px-7 py-2.5 rounded-full bg-gradient-to-r from-gold-300 to-gold-400 text-charcoal-950 font-bold text-xs uppercase tracking-wider hover:brightness-110 transition"
              >
                Done
              </button>
            </div>
          ) : (
            <>
              <div className="mb-6">
                <span className="inline-flex items-center gap-1.5 text-[10px] uppercase tracking-[0.25em] text-gold-300 font-bold mb-2">
                  <Sparkles className="w-3.5 h-3.5 text-gold-400" />
                  <span>{companyInfo.name} • Direct Desk</span>
                </span>
                <h2 id="quote-modal-title" className="font-serif text-2xl sm:text-4xl font-bold text-white leading-tight">
                  Check Availability &amp; Pricing
                </h2>
                <p className="text-xs sm:text-sm text-slate-300 mt-1.5">
                  Share your event date, guest scale, and vision for instant availability &amp; a transparent itemized quote.
                </p>
              </div>

              <form onSubmit={handleSubmit} className="space-y-3.5">
                <div>
                  <label className="block text-[11px] font-semibold uppercase tracking-wider text-slate-300 mb-1">
                    Your Name *
                  </label>
                  <input
                    type="text"
                    name="name"
                    required
                    value={formData.name}
                    onChange={handleChange}
                    placeholder="e.g. Vikram Singhania"
                    className="w-full px-3.5 py-2.5 rounded-xl bg-charcoal-900 border border-slate-700/80 focus:border-gold-400 focus:outline-none text-white text-base sm:text-sm placeholder:text-slate-500 transition-colors"
                  />
                </div>

                <div className="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                  <div>
                    <label className="block text-[11px] font-semibold uppercase tracking-wider text-slate-300 mb-1">
                      Your Email *
                    </label>
                    <input
                      type="email"
                      name="email"
                      required
                      value={formData.email}
                      onChange={handleChange}
                      placeholder="name@company.com"
                      className="w-full px-3.5 py-2.5 rounded-xl bg-charcoal-900 border border-slate-700/80 focus:border-gold-400 focus:outline-none text-white text-base sm:text-sm placeholder:text-slate-500 transition-colors"
                    />
                  </div>
                  <div>
                    <label className="block text-[11px] font-semibold uppercase tracking-wider text-slate-300 mb-1">
                      Contact Number (10 Digits) *
                    </label>
                    <input
                      type="tel"
                      name="phone"
                      inputMode="numeric"
                      maxLength={10}
                      pattern="[0-9]{10}"
                      required
                      value={formData.phone}
                      onChange={handleChange}
                      placeholder="e.g. 9830012345"
                      className="w-full px-3.5 py-2.5 rounded-xl bg-charcoal-900 border border-slate-700/80 focus:border-gold-400 focus:outline-none text-white text-base sm:text-sm placeholder:text-slate-500 transition-colors"
                    />
                  </div>
                </div>

                <div className="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                  <div>
                    <label className="block text-[11px] font-semibold uppercase tracking-wider text-slate-300 mb-1">
                      Event Discipline *
                    </label>
                    <select
                      name="eventType"
                      required
                      value={formData.eventType}
                      onChange={handleChange}
                      className="w-full px-3.5 py-2.5 rounded-xl bg-charcoal-900 border border-slate-700/80 focus:border-gold-400 focus:outline-none text-white text-base sm:text-sm transition-colors"
                    >
                      <option value="">Select Event Service</option>
                      {services.map((s) => (
                        <option key={s.id} value={s.quoteKey || s.id}>
                          {s.title}
                        </option>
                      ))}
                      <option value="other">Other Custom Event</option>
                    </select>
                  </div>
                  <div>
                    <label className="block text-[11px] font-semibold uppercase tracking-wider text-slate-300 mb-1">
                      City / Preferred Venue
                    </label>
                    <input
                      type="text"
                      name="venueCity"
                      value={formData.venueCity}
                      onChange={handleChange}
                      placeholder="e.g. Kolkata, Udaipur, Goa"
                      className="w-full px-3.5 py-2.5 rounded-xl bg-charcoal-900 border border-slate-700/80 focus:border-gold-400 focus:outline-none text-white text-base sm:text-sm placeholder:text-slate-500 transition-colors"
                    />
                  </div>
                </div>

                <div className="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                  <div>
                    <label className="block text-[11px] font-semibold uppercase tracking-wider text-slate-300 mb-1">
                      Function Date
                    </label>
                    <input
                      type="date"
                      name="eventDate"
                      value={formData.eventDate}
                      onChange={handleChange}
                      className="w-full px-3.5 py-2.5 rounded-xl bg-charcoal-900 border border-slate-700/80 focus:border-gold-400 focus:outline-none text-white text-base sm:text-sm transition-colors"
                    />
                  </div>
                  <div>
                    <label className="block text-[11px] font-semibold uppercase tracking-wider text-slate-300 mb-1">
                      Estimated Guests
                    </label>
                    <select
                      name="guestCount"
                      value={formData.guestCount}
                      onChange={handleChange}
                      className="w-full px-3.5 py-2.5 rounded-xl bg-charcoal-900 border border-slate-700/80 focus:border-gold-400 focus:outline-none text-white text-base sm:text-sm transition-colors"
                    >
                      <option value="">Select Guest Count</option>
                      <option value="under-100">Under 100 Guests</option>
                      <option value="100-249">100 – 249 Guests</option>
                      <option value="250-499">250 – 499 Guests</option>
                      <option value="500-plus">500+ Guests</option>
                    </select>
                  </div>
                </div>

                <div>
                  <label className="block text-[11px] font-semibold uppercase tracking-wider text-slate-300 mb-1">
                    Your Brief
                  </label>
                  <textarea
                    rows={2}
                    name="message"
                    value={formData.message}
                    onChange={handleChange}
                    placeholder="Share venue ideas, celebration theme, or key requirements..."
                    className="w-full px-3.5 py-2.5 rounded-xl bg-charcoal-900 border border-slate-700/80 focus:border-gold-400 focus:outline-none text-white text-base sm:text-sm resize-none placeholder:text-slate-500 transition-colors"
                  />
                </div>

                {/* Hidden anti-bot honeypot */}
                <div aria-hidden="true" style={{ position: 'absolute', left: '-9999px', width: 0, height: 0, overflow: 'hidden' }}>
                  <label htmlFor="quote-website-hp">Website</label>
                  <input
                    id="quote-website-hp"
                    type="text"
                    name="website_hp"
                    tabIndex={-1}
                    autoComplete="off"
                    value={formData.website_hp}
                    onChange={handleChange}
                  />
                </div>

                {/* Lightweight human verification */}
                <div className="p-3 rounded-xl bg-charcoal-900 border border-slate-700/80 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                  <div className="flex items-center gap-2 text-xs font-semibold text-gold-200">
                    <ShieldCheck className="w-4 h-4 text-gold-400 shrink-0" />
                    <span>Security Check *: {challenge.question || 'Loading...'}</span>
                    <button
                      type="button"
                      onClick={loadChallenge}
                      aria-label="Refresh security question"
                      className="p-1 rounded-lg hover:bg-white/10 text-gold-300 transition"
                    >
                      <RefreshCw className="w-3.5 h-3.5" />
                    </button>
                  </div>
                  <input
                    type="text"
                    inputMode="numeric"
                    pattern="[0-9]*"
                    name="challenge_answer"
                    required
                    value={formData.challenge_answer}
                    onChange={handleChange}
                    placeholder="Answer"
                    className="w-full sm:w-28 px-3 py-2 rounded-lg bg-charcoal-950 border border-slate-700 focus:border-gold-400 focus:outline-none text-white text-sm font-semibold"
                  />
                </div>

                {submitError && (
                  <div className="p-3 rounded-xl bg-red-500/15 border border-red-400/40 text-xs font-semibold text-red-200">
                    {submitError}
                  </div>
                )}

                <div className="flex flex-col sm:flex-row gap-2.5 pt-1">
                  <button
                    type="submit"
                    disabled={submitting}
                    className="flex-1 py-3 rounded-xl bg-gradient-to-r from-blue-600 to-sky-500 hover:from-blue-700 hover:to-sky-600 text-white font-bold text-xs uppercase tracking-widest transition-all shadow-lg flex items-center justify-center gap-2"
                  >
                    <span>{submitting ? 'Checking...' : 'Check Availability & Prices'}</span>
                    <ArrowUpRight className="w-4 h-4" />
                  </button>
                  <a
                    href={`https://wa.me/${companyInfo.whatsapp}?text=${encodeURIComponent('Hello ARZU EVENT! I would like to check availability and pricing for my upcoming event.')}`}
                    target="_blank"
                    rel="noopener noreferrer"
                    className="px-4 py-3 rounded-xl bg-emerald-600/90 hover:bg-emerald-500 text-white font-bold text-xs uppercase tracking-wider transition-all flex items-center justify-center gap-1.5"
                  >
                    <MessageCircle className="w-4 h-4" />
                    <span>WhatsApp</span>
                  </a>
                </div>
              </form>
            </>
          )}
        </div>

        {/* Right Column: Theatrical Stage Backdrop (Craftworld visual polish) */}
        <div className="hidden md:flex md:col-span-5 relative flex-col justify-end p-8 bg-charcoal-900 overflow-hidden">
          <img
            src="https://images.unsplash.com/photo-1470229722913-7c0e2dbbafd3?auto=format&fit=crop&w=1000&q=85"
            alt="Stage Production & Lighting"
            className="absolute inset-0 w-full h-full object-cover opacity-80"
          />
          <div className="absolute inset-0 bg-gradient-to-t from-charcoal-950 via-charcoal-950/65 to-transparent" />
          <div className="absolute inset-0 bg-gradient-to-r from-charcoal-950 via-transparent to-transparent" />

          <div className="relative z-10 space-y-4">
            <span className="inline-block px-3 py-1 rounded-full bg-black/60 backdrop-blur-md border border-gold-400/40 text-gold-300 text-[10px] font-bold uppercase tracking-widest">
              Production Guarantee
            </span>
            <h4 className="font-serif text-xl font-bold text-white leading-snug">
              Crafted with Architectural Precision &amp; Royal Warmth
            </h4>
            <div className="space-y-2.5 text-xs text-slate-200">
              <div className="flex items-center gap-2.5">
                <Clock className="w-4 h-4 text-gold-300 shrink-0" />
                <span>Senior Director callback within 24 hours</span>
              </div>
              <div className="flex items-center gap-2.5">
                <Compass className="w-4 h-4 text-gold-300 shrink-0" />
                <span>3D spatial stage &amp; decor concept renders</span>
              </div>
              <div className="flex items-center gap-2.5">
                <ShieldCheck className="w-4 h-4 text-gold-300 shrink-0" />
                <span>In-house AV, trussing &amp; dual-backup power</span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  );
}
