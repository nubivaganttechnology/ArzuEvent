import React, { useState, useEffect, useCallback, useRef } from 'react';
import { useSearchParams, Link } from 'react-router-dom';
import { Sparkles, MapPin, Phone, Mail, Send, CheckCircle2, ShieldCheck, MessageSquare, ExternalLink, RefreshCw } from 'lucide-react';
import { useSiteData } from '../context/SiteDataContext';
import { submitInquiry, fetchInquiryChallenge } from '../api/client';
import JourneyBridge from '../components/common/JourneyBridge';
import SEOHead from '../components/common/SEOHead';

export default function ContactPage() {
  const { companyInfo, services } = useSiteData();
  const [searchParams] = useSearchParams();
  const preSelectedService = searchParams.get('service') || '';

  const [dateUndecided, setDateUndecided] = useState(false);
  const [formData, setFormData] = useState({
    name: '',
    phone: '',
    email: '',
    eventType: preSelectedService ? (preSelectedService === 'weddings' ? 'wedding' : preSelectedService) : '',
    eventDate: '',
    guestCount: '',
    budgetRange: '',
    venueCity: '',
    message: '',
    website_hp: '',
    challenge_answer: ''
  });

  const [challenge, setChallenge] = useState({ question: '', token: '' });
  const [submitted, setSubmitted] = useState(false);
  const [submitting, setSubmitting] = useState(false);
  const [submitError, setSubmitError] = useState('');
  const openedAtRef = useRef(Date.now());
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
    openedAtRef.current = Date.now();
    loadChallenge();
  }, [loadChallenge]);

  const handleChange = (e) => {
    const { name, value } = e.target;
    if (!firstInputAtRef.current) {
      firstInputAtRef.current = Date.now();
    }
    if (name !== 'website_hp') {
      touchedFieldsRef.current.add(name);
    }
    const nextValue = name === 'phone' ? value.replace(/\D/g, '').slice(0, 10) : value;
    setFormData({ ...formData, [name]: nextValue });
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
      setSubmitError('Phone number must be exactly 10 digits.');
      return;
    }
    if (formData.message.trim() && /^\d+$/.test(formData.message.trim())) {
      setSubmitError('Please describe your event requirements in words.');
      return;
    }
    if (!challenge.token || !formData.challenge_answer.trim()) {
      setSubmitError('Please answer the quick security check question before submitting.');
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
        fields_touched: touchedFieldsRef.current.size
      });
      if (res && res.success) {
        setSubmitted(true);
      } else {
        setSubmitError(res?.message || 'Could not submit inquiry. Please verify fields or call us directly.');
        loadChallenge();
      }
    } catch (err) {
      setSubmitError('Unable to reach server. Please call or WhatsApp us directly.');
      loadChallenge();
    }

    setSubmitting(false);
  };

  return (
    <div className="pt-20 sm:pt-24 bg-ivory-100 overflow-x-hidden">
      <SEOHead
        title="Contact & Consultation | ARZU EVENT Kolkata"
        description="Book a consultation with ARZU EVENT in Ultodanga, Bidhannagar, Kolkata 700067. Call 7063376801 or 7908604826 for luxury weddings and corporate events."
        keywords="contact ARZU EVENT, book wedding planner Kolkata, corporate event quote Bidhannagar, Ultodanga event office"
        canonicalPath="/contact"
        structuredData={{
          '@context': 'https://schema.org',
          '@type': 'ContactPage',
          name: 'Contact ARZU EVENT',
          url: 'https://arzuevent.com/contact'
        }}
      />
      
      {/* 1. LUXURY EDITORIAL HERO & INSTANT CHANNELS FOR BUSY VISITORS */}
      <section className="relative py-14 sm:py-20 overflow-hidden bg-gradient-to-b from-sky-100/75 via-ivory-100 to-white border-b border-blue-200/70 mb-12 text-center">
        <div className="absolute inset-0 bg-editorial-grid opacity-65 pointer-events-none" />
        <div className="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
          <div className="inline-flex items-center gap-2 px-4 py-1.5 rounded-full border border-blue-200 bg-white shadow-sm mb-5">
            <Sparkles className="w-3.5 h-3.5 text-blue-600" />
            <span className="text-[11px] uppercase tracking-[0.25em] text-blue-700 font-bold">Let’s Begin The Story</span>
          </div>
          <h1 className="font-serif text-3xl sm:text-5xl lg:text-6xl font-bold text-charcoal-950 mb-4">
            Request a <span className="gold-gradient-text italic">Bespoke Consultation</span>
          </h1>
          <p className="text-charcoal-800 text-sm sm:text-base max-w-2xl mx-auto font-normal leading-relaxed mb-7">
            Share your envisioned date, guest count, and theme — or connect immediately by call or WhatsApp. Our senior directors review every request within 24 hours.
          </p>

          {/* Fast Connect Strip for Busy Hosts */}
          <div className="grid grid-cols-2 sm:inline-flex flex-wrap items-center justify-center gap-2.5 bg-white/95 backdrop-blur-sm border border-blue-200 rounded-2xl p-3 sm:px-5 shadow-md w-full sm:w-auto max-w-md sm:max-w-none mx-auto">
            <a
              href={`tel:${companyInfo.phone.replace(/\s+/g, '')}`}
              className="inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold uppercase tracking-wider transition-colors"
            >
              <Phone className="w-3.5 h-3.5" />
              <span>Call Direct</span>
            </a>
            <a
              href={`https://wa.me/${companyInfo.whatsapp}?text=${encodeURIComponent("Hello ARZU EVENT! I would like to inquire about event management services.")}`}
              target="_blank"
              rel="noopener noreferrer"
              className="inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold uppercase tracking-wider transition-colors"
            >
              <MessageSquare className="w-3.5 h-3.5" />
              <span>WhatsApp</span>
            </a>
            <span className="col-span-2 sm:col-span-1 text-[11px] text-charcoal-700 font-semibold px-2 pt-0.5 sm:pt-0">
              {companyInfo.phone} • Kolkata HQ &amp; Pan India
            </span>
          </div>

          {/* Mobile Quick Jumps */}
          <div className="mt-4 flex lg:hidden flex-wrap items-center justify-center gap-2">
            <a
              href="#inquiry-form"
              className="px-3.5 py-1.5 rounded-full bg-white border border-blue-200 text-[11px] font-bold text-blue-800 shadow-xs"
            >
              Fill 1-Min Form ↓
            </a>
            <a
              href="#office-location"
              className="px-3.5 py-1.5 rounded-full bg-white border border-blue-200 text-[11px] font-bold text-blue-800 shadow-xs"
            >
              Office Address &amp; Map ↓
            </a>
          </div>
        </div>
      </section>

      {/* 1.5 QUICK 3-STEP EXPECTATION BAR */}
      <section className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mb-8 sm:mb-10">
        <div className="flex overflow-x-auto no-scrollbar snap-x gap-3 -mx-4 px-4 pb-1 md:mx-0 md:px-0 md:pb-0 md:grid md:grid-cols-3 md:gap-4">
          {[
            { step: '01', title: '1-Minute Brief', desc: 'Share event type, tentative date & city below.' },
            { step: '02', title: '24-Hour Director Call', desc: 'Alauddin Sk or senior planner connects to align vision.' },
            { step: '03', title: 'Concept & Itemized Quote', desc: 'Clear budget breakdown with zero hidden fees.' }
          ].map((s) => (
            <div key={s.step} className="w-[78%] max-w-[290px] shrink-0 snap-start md:w-auto md:max-w-none bg-white rounded-2xl p-4 sm:p-5 border border-blue-200/80 shadow-xs flex items-center gap-3.5 sm:gap-4">
              <div className="w-10 h-10 rounded-xl bg-sky-50 border border-blue-200 font-serif font-bold text-blue-700 flex items-center justify-center shrink-0">
                {s.step}
              </div>
              <div>
                <h2 className="font-serif text-sm sm:text-base font-bold text-charcoal-950">{s.title}</h2>
                <p className="text-xs text-charcoal-600">{s.desc}</p>
              </div>
            </div>
          ))}
        </div>
      </section>

      {/* 2. MAIN FORM & DETAILS CONTAINER */}
      <section className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div className="grid grid-cols-1 lg:grid-cols-12 gap-8 sm:gap-10 items-start">
          
          {/* Left Column: The Inquiry Form */}
          <div id="inquiry-form" className="scroll-mt-24 lg:col-span-7 min-w-0 luxury-card rounded-3xl p-5 sm:p-10 border border-champagne-300 shadow-xl relative bg-white">
            
            {submitted ? (
              <div className="text-center py-12 space-y-4 animate-fadeIn">
                <div className="w-14 h-14 rounded-full bg-emerald-50 border border-emerald-300 flex items-center justify-center mx-auto text-emerald-600">
                  <CheckCircle2 className="w-7 h-7" />
                </div>
                <h3 className="font-serif text-2xl sm:text-3xl font-bold text-charcoal-950">Inquiry Received with Honor</h3>
                <p className="text-charcoal-800 text-sm max-w-md mx-auto leading-relaxed">
                  Thank you, <span className="text-gold-700 font-bold">{formData.name || 'valued guest'}</span>. Your event details have been logged. A senior event director will contact you on <span className="text-gold-700 font-semibold">{formData.phone || 'your phone'}</span> shortly.
                </p>
                <div className="pt-3">
                  <button
                    onClick={() => {
                      setSubmitted(false);
                      setFormData({
                        name: '',
                        phone: '',
                        email: '',
                        eventType: '',
                        eventDate: '',
                        guestCount: '',
                        budgetRange: '',
                        venueCity: '',
                        message: '',
                        website_hp: '',
                        challenge_answer: ''
                      });
                      setDateUndecided(false);
                      openedAtRef.current = Date.now();
                      firstInputAtRef.current = 0;
                      touchedFieldsRef.current = new Set();
                      loadChallenge();
                    }}
                    className="px-6 py-2 rounded-full border border-champagne-300 text-charcoal-800 text-xs font-bold uppercase tracking-wider hover:bg-ivory-100"
                  >
                    Submit Another Inquiry
                  </button>
                </div>
              </div>
            ) : (
              <form onSubmit={handleSubmit} className="space-y-5">
                <div>
                  <h2 className="font-serif text-2xl font-bold text-charcoal-950 mb-0.5">Tell Us About Your Celebration</h2>
                  <p className="text-xs text-charcoal-600">All information is kept strictly confidential under client privacy protocol.</p>
                </div>

                <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                  <div>
                    <label className="block text-xs uppercase tracking-wider text-charcoal-800 font-bold mb-1.5">
                      Full Name *
                    </label>
                    <input
                      type="text"
                      name="name"
                      required
                      value={formData.name}
                      onChange={handleChange}
                      placeholder="e.g. Vikram Singhania"
                      className="w-full px-4 py-2.5 rounded-xl bg-ivory-50 border border-champagne-300 focus:border-gold-500 focus:outline-none text-charcoal-950 text-base sm:text-sm placeholder:text-slate-400"
                    />
                  </div>

                  <div>
                    <label className="block text-xs uppercase tracking-wider text-charcoal-800 font-bold mb-1.5">
                      Phone / WhatsApp (10 Digits) *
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
                      className="w-full px-4 py-2.5 rounded-xl bg-ivory-50 border border-champagne-300 focus:border-gold-500 focus:outline-none text-charcoal-950 text-base sm:text-sm placeholder:text-slate-400"
                    />
                  </div>
                </div>

                <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                  <div>
                    <label className="block text-xs uppercase tracking-wider text-charcoal-800 font-bold mb-1.5">
                      Email Address *
                    </label>
                    <input
                      type="email"
                      name="email"
                      required
                      value={formData.email}
                      onChange={handleChange}
                      placeholder="vikram@company.com"
                      className="w-full px-4 py-2.5 rounded-xl bg-ivory-50 border border-champagne-300 focus:border-gold-500 focus:outline-none text-charcoal-950 text-base sm:text-sm placeholder:text-slate-400"
                    />
                  </div>

                  <div>
                    <label className="block text-xs uppercase tracking-wider text-charcoal-800 font-bold mb-1.5">
                      Event Type *
                    </label>
                    <select
                      name="eventType"
                      required
                      value={formData.eventType}
                      onChange={handleChange}
                      className="w-full px-4 py-2.5 rounded-xl bg-ivory-50 border border-champagne-300 focus:border-gold-500 focus:outline-none text-charcoal-950 text-base sm:text-sm font-medium"
                    >
                      <option value="">Select Event Type *</option>
                      {services.map((s) => (
                        <option key={s.id} value={s.quoteKey || s.id}>
                          {s.title}
                        </option>
                      ))}
                      <option value="other">Other Bespoke Event</option>
                    </select>
                  </div>
                </div>

                {/* Date with "Date not decided yet" option */}
                <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
                  <div className="sm:col-span-1">
                    <div className="flex items-center justify-between mb-1.5">
                      <label className="block text-xs uppercase tracking-wider text-charcoal-800 font-bold">
                        Tentative Date
                      </label>
                    </div>
                    <input
                      type="date"
                      name="eventDate"
                      disabled={dateUndecided}
                      value={dateUndecided ? '' : formData.eventDate}
                      onChange={handleChange}
                      className={`w-full px-4 py-2.5 rounded-xl bg-ivory-50 border border-champagne-300 text-charcoal-950 text-base sm:text-sm ${
                        dateUndecided ? 'opacity-50 cursor-not-allowed bg-slate-100' : 'focus:border-gold-500'
                      }`}
                    />
                    <label className="flex items-center gap-2 mt-2 cursor-pointer text-xs text-charcoal-700 py-0.5">
                      <input 
                        type="checkbox" 
                        checked={dateUndecided} 
                        onChange={(e) => {
                          setDateUndecided(e.target.checked);
                          if (e.target.checked) setFormData({ ...formData, eventDate: 'Date flexible / undecided' });
                        }}
                        className="w-4 h-4 rounded border-champagne-300 text-gold-700 focus:ring-gold-500"
                      />
                      <span>Date not decided yet</span>
                    </label>
                  </div>

                  {/* Non-overlapping guest count choices */}
                  <div className="sm:col-span-1">
                    <label className="block text-xs uppercase tracking-wider text-charcoal-800 font-bold mb-1.5">
                      Guest Count *
                    </label>
                    <select
                      name="guestCount"
                      required
                      value={formData.guestCount}
                      onChange={handleChange}
                      className="w-full px-4 py-2.5 rounded-xl bg-ivory-50 border border-champagne-300 focus:border-gold-500 focus:outline-none text-charcoal-950 text-base sm:text-sm font-medium"
                    >
                      <option value="">Select Guest Count *</option>
                      <option value="under-100">Under 100 Guests</option>
                      <option value="100-149">100 – 149 Guests</option>
                      <option value="150-299">150 – 299 Guests</option>
                      <option value="300-599">300 – 599 Guests</option>
                      <option value="600-plus">600+ Guests</option>
                    </select>
                  </div>

                  {/* Budget Range selector with deliberate prompt */}
                  <div className="sm:col-span-1">
                    <label className="block text-xs uppercase tracking-wider text-charcoal-800 font-bold mb-1.5">
                      Budget Range *
                    </label>
                    <select
                      name="budgetRange"
                      required
                      value={formData.budgetRange}
                      onChange={handleChange}
                      className="w-full px-4 py-2.5 rounded-xl bg-ivory-50 border border-champagne-300 focus:border-gold-500 focus:outline-none text-charcoal-950 text-base sm:text-sm font-medium"
                    >
                      <option value="">Select Budget Range *</option>
                      <option value="flexible">Open / Recommend for Vision</option>
                      <option value="standard">₹5L – under ₹15L</option>
                      <option value="luxury">₹15L – under ₹50L</option>
                      <option value="bespoke">₹50L+</option>
                    </select>
                  </div>
                </div>

                <div>
                  <label className="block text-xs uppercase tracking-wider text-charcoal-800 font-bold mb-1.5">
                    Desired Venue or Host City
                  </label>
                  <input
                    type="text"
                    name="venueCity"
                    value={formData.venueCity}
                    onChange={handleChange}
                    placeholder="e.g. Kolkata, Udaipur, Goa, or Local"
                    className="w-full px-4 py-2.5 rounded-xl bg-ivory-50 border border-champagne-300 focus:border-gold-500 focus:outline-none text-charcoal-950 text-base sm:text-sm placeholder:text-slate-400"
                  />
                </div>

                <div>
                  <label className="block text-xs uppercase tracking-wider text-charcoal-800 font-bold mb-1.5">
                    Event Vision or Specific Details
                  </label>
                  <textarea
                    rows={3}
                    name="message"
                    value={formData.message}
                    onChange={handleChange}
                    placeholder="Tell us about the atmosphere, key artists, or specific requirements..."
                    className="w-full px-4 py-2.5 rounded-xl bg-ivory-50 border border-champagne-300 focus:border-gold-500 focus:outline-none text-charcoal-950 text-base sm:text-sm resize-none placeholder:text-slate-400"
                  ></textarea>
                </div>

                {/* Hidden anti-bot honeypot */}
                <div aria-hidden="true" style={{ position: 'absolute', left: '-9999px', width: 0, height: 0, overflow: 'hidden' }}>
                  <label htmlFor="contact-website-hp">Website</label>
                  <input
                    id="contact-website-hp"
                    type="text"
                    name="website_hp"
                    tabIndex={-1}
                    autoComplete="off"
                    value={formData.website_hp}
                    onChange={handleChange}
                  />
                </div>

                {/* Lightweight human verification */}
                <div className="p-3.5 rounded-2xl bg-sky-50/70 border border-blue-200/80 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                  <div className="flex items-center gap-2 text-xs font-bold text-charcoal-900">
                    <ShieldCheck className="w-4 h-4 text-blue-600 shrink-0" />
                    <span>Security Check *: {challenge.question || 'Loading...'}</span>
                    <button
                      type="button"
                      onClick={loadChallenge}
                      aria-label="Refresh security question"
                      className="p-1 rounded-lg hover:bg-blue-100 text-blue-700 transition"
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
                    placeholder="Enter answer"
                    className="w-full sm:w-36 px-3.5 py-2 rounded-xl bg-white border border-blue-200 focus:border-blue-500 focus:outline-none text-charcoal-950 text-sm font-semibold"
                  />
                </div>

                {submitError && (
                  <div className="p-3.5 rounded-xl bg-red-50 border border-red-200 text-xs font-semibold text-red-700">
                    {submitError}
                  </div>
                )}

                <button
                  type="submit"
                  disabled={submitting}
                  className="w-full py-3.5 rounded-full bg-gradient-to-r from-blue-600 to-sky-500 hover:from-blue-700 hover:to-sky-600 text-white font-bold text-xs uppercase tracking-wider transition-all shadow-md hover:shadow-lg flex items-center justify-center gap-2"
                >
                  {submitting ? (
                    <span>Registering Consultation Request...</span>
                  ) : (
                    <>
                      <Send className="w-4 h-4 text-white" />
                      <span>Submit Event Inquiry</span>
                    </>
                  )}
                </button>

                <div className="flex flex-col items-center justify-center gap-1.5 text-[11px] text-charcoal-600 pt-1 font-medium text-center">
                  <div className="flex items-center gap-2">
                    <ShieldCheck className="w-3.5 h-3.5 text-gold-700 shrink-0" />
                    <span>Your submission is securely dispatched directly to our event planning team.</span>
                  </div>
                  <p className="text-[10px] text-charcoal-500">
                    By submitting, you agree to our{' '}
                    <Link to="/privacy-policy" className="text-gold-700 underline hover:text-charcoal-900">Privacy Policy</Link>,{' '}
                    <Link to="/terms-and-conditions" className="text-gold-700 underline hover:text-charcoal-900">Terms &amp; Conditions</Link>, and{' '}
                    <Link to="/refund-cancellation-policy" className="text-gold-700 underline hover:text-charcoal-900">Refund &amp; Cancellation Policy</Link>.
                  </p>
                </div>
              </form>
            )}

          </div>

          {/* Right Column: Contact Cards & Exact Google Maps Pin */}
          <div id="office-location" className="scroll-mt-24 lg:col-span-5 min-w-0 space-y-5">
            
            <div className="luxury-card rounded-3xl p-6 sm:p-7 border border-champagne-300 space-y-5 bg-white shadow-md">
              <h2 className="font-serif text-xl sm:text-2xl font-bold text-charcoal-950 mb-1">Direct Concierge</h2>
              <p className="text-xs text-charcoal-700 leading-relaxed">
                Prefer an immediate conversation? Connect with our event directors directly.
              </p>

              <div className="space-y-3 pt-1">
                <div className="flex items-center gap-3.5 p-3.5 rounded-2xl bg-sky-50/50 border border-blue-100 hover:border-blue-400 transition-colors group">
                  <div className="w-9 h-9 rounded-xl bg-sky-100 flex items-center justify-center text-blue-700 group-hover:bg-blue-600 group-hover:text-white transition-colors shrink-0">
                    <Phone className="w-4 h-4" />
                  </div>
                  <div className="min-w-0">
                    <p className="text-[10px] uppercase tracking-wider text-charcoal-600 font-bold">Contact Numbers</p>
                    <p className="text-sm font-bold text-charcoal-950 flex flex-wrap items-center gap-x-2">
                      <a href={`tel:${companyInfo.phone.replace(/\s+/g, '')}`} className="hover:text-gold-700 transition-colors">
                        {companyInfo.phone}
                      </a>
                      {companyInfo.secondaryPhone && (
                        <>
                          <span className="text-charcoal-400">/</span>
                          <a href={`tel:${companyInfo.secondaryPhone.replace(/\s+/g, '')}`} className="hover:text-gold-700 transition-colors">
                            {companyInfo.secondaryPhone}
                          </a>
                        </>
                      )}
                    </p>
                  </div>
                </div>

                <a
                  href={`https://wa.me/${companyInfo.whatsapp}?text=${encodeURIComponent("Hello ARZU EVENT! I would like to inquire about event management services.")}`}
                  target="_blank"
                  rel="noopener noreferrer"
                  className="flex items-center gap-3.5 p-3.5 rounded-2xl bg-emerald-50/60 border border-emerald-200 hover:border-emerald-500 transition-colors group"
                >
                  <div className="w-9 h-9 rounded-xl bg-emerald-100 flex items-center justify-center text-emerald-700 group-hover:bg-emerald-600 group-hover:text-white transition-colors shrink-0">
                    <MessageSquare className="w-4 h-4" />
                  </div>
                  <div className="min-w-0">
                    <p className="text-[10px] uppercase tracking-wider text-emerald-800 font-bold">WhatsApp Concierge</p>
                    <p className="text-sm font-bold text-emerald-950">{companyInfo.mobile} (Instant)</p>
                  </div>
                </a>

                <a
                  href={`mailto:${companyInfo.email}`}
                  className="flex items-center gap-3.5 p-3.5 rounded-2xl bg-sky-50/50 border border-blue-100 hover:border-blue-400 transition-colors group"
                >
                  <div className="w-9 h-9 rounded-xl bg-sky-100 flex items-center justify-center text-blue-700 group-hover:bg-blue-600 group-hover:text-white transition-colors shrink-0">
                    <Mail className="w-4 h-4" />
                  </div>
                  <div className="min-w-0">
                    <p className="text-[10px] uppercase tracking-wider text-charcoal-600 font-bold">Official Inquiries</p>
                    <p className="text-sm font-bold text-charcoal-950 break-all">{companyInfo.email}</p>
                  </div>
                </a>

                <div className="flex items-center gap-3.5 p-3.5 rounded-2xl bg-ivory-50 border border-champagne-200">
                  <div className="w-9 h-9 rounded-xl bg-gold-100 flex items-center justify-center text-gold-800 shrink-0">
                    <MapPin className="w-4 h-4" />
                  </div>
                  <div className="min-w-0">
                    <p className="text-[10px] uppercase tracking-wider text-charcoal-600 font-bold">Office</p>
                    <p className="text-xs text-charcoal-900 leading-relaxed font-medium">{companyInfo.address}</p>
                  </div>
                </div>
              </div>
            </div>

            {/* Functional Location & Exact Office Google Maps Card */}
            <div className="luxury-card rounded-3xl p-5 border border-champagne-300 overflow-hidden bg-white shadow-md">
              <div className="flex items-center justify-between mb-3">
                <span className="text-xs font-bold text-charcoal-950 uppercase tracking-wider">Office Headquarters</span>
                <span className="text-[10px] text-emerald-700 flex items-center gap-1 font-bold">
                  <span className="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                  In-Person Visits By Appointment
                </span>
              </div>
              
              {/* Embedded Google Map with precise pin */}
              <div className="w-full h-44 rounded-2xl overflow-hidden border border-champagne-200 mb-3 relative bg-slate-100">
                <iframe
                  title="ARZU EVENT Corporate Office Location"
                  width="100%"
                  height="100%"
                  style={{ border: 0 }}
                  loading="lazy"
                  allowFullScreen
                  referrerPolicy="no-referrer-when-downgrade"
                  src={`https://maps.google.com/maps?q=${encodeURIComponent(companyInfo.address)}&t=&z=15&ie=UTF8&iwloc=&output=embed`}
                />
              </div>

              <div className="p-3.5 rounded-2xl bg-ivory-50 border border-champagne-200 space-y-2.5">
                <div className="flex items-start gap-2.5">
                  <MapPin className="w-4 h-4 text-gold-700 shrink-0 mt-0.5" />
                  <div>
                    <p className="text-xs font-bold text-charcoal-950">{companyInfo.name} Office</p>
                    <p className="text-[11px] text-charcoal-700">{companyInfo.address}</p>
                  </div>
                </div>

                <a 
                  href={companyInfo.googleMapsUrl || `https://maps.google.com/?q=${encodeURIComponent(companyInfo.address)}`}
                  target="_blank"
                  rel="noopener noreferrer"
                  className="inline-flex items-center justify-center gap-2 w-full py-2 rounded-xl bg-white hover:bg-ivory-100 border border-champagne-300 text-xs font-bold text-charcoal-900 transition-colors shadow-sm"
                >
                  <span>Open Verified Pin in Google Maps</span>
                  <ExternalLink className="w-3.5 h-3.5 text-gold-700" />
                </a>
              </div>
            </div>

          </div>

        </div>
      </section>

      {/* 3. CONNECTED JOURNEY BRIDGE */}
      <div className="mt-16">
        <JourneyBridge
          current="contact"
          heading="Need Inspiration While We Prepare Your Proposal?"
          subheading="Review our event capabilities, past showcases, planning phases, or founders' background anytime."
        />
      </div>

    </div>
  );
}
