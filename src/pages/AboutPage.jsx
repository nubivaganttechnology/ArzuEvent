import React, { useState } from 'react';
import { Link } from 'react-router-dom';
import {
  Sparkles,
  ShieldCheck,
  HeartHandshake,
  Award,
  Compass,
  Eye,
  Heart,
  MapPin,
  Briefcase,
  PartyPopper,
  Plane,
  CheckCircle2,
  Phone,
  Globe,
  Building2,
  GraduationCap,
  Lightbulb,
  ArrowUpRight,
  ArrowRight,
  CalendarHeart,
  Star
} from 'lucide-react';
import { useSiteData } from '../context/SiteDataContext';
import ReadyCtaBanner from '../components/common/ReadyCtaBanner';
import JourneyBridge from '../components/common/JourneyBridge';
import SEOHead from '../components/common/SEOHead';

export default function AboutPage({ onOpenQuote }) {
  const { aboutContent, companyInfo, presenceCities } = useSiteData();
  const [expandedLeaders, setExpandedLeaders] = useState({});

  const leaders = Array.isArray(aboutContent.leaders) ? aboutContent.leaders : [];
  const whatWeDo = Array.isArray(aboutContent.whatWeDo) ? aboutContent.whatWeDo : [];
  const whyChoose = Array.isArray(aboutContent.whyChoose) ? aboutContent.whyChoose : [];
  const coreValues = Array.isArray(aboutContent.coreValues) ? aboutContent.coreValues : [];
  const whoWeAreParagraphs = Array.isArray(aboutContent.whoWeAreParagraphs)
    ? aboutContent.whoWeAreParagraphs
    : [aboutContent.storyParagraph1, aboutContent.storyParagraph2].filter(Boolean);
  const journeyMilestones = Array.isArray(aboutContent.journeyMilestones)
    ? aboutContent.journeyMilestones
    : [];

  const serviceIcons = [Heart, Plane, Briefcase, PartyPopper];
  const valueIcons = [ShieldCheck, Lightbulb, Award, Compass, HeartHandshake];

  const primaryPhone = companyInfo?.phone || '+91 70633 76801';
  const secondaryPhone = companyInfo?.secondaryPhone || '+91 79086 04826';
  const address =
    companyInfo?.address || 'Ultodanga, Bidhannagar, Kolkata – 700067, West Bengal, India.';

  return (
    <div className="pt-20 sm:pt-24 bg-ivory-100 text-charcoal-950 overflow-x-hidden">
      <SEOHead
        title="About Arzu Event | Established 2016 • Kolkata & Pan India"
        description="Turning Dreams into Experiences. Established in 2016 in Kolkata by Alauddin Sk and Sabana Azmi, Arzu Event delivers weddings, destination weddings & corporate events across India."
        keywords="about Arzu Event, Alauddin Sk, Sabana Azmi, event management Kolkata, wedding planners Kolkata, destination wedding India, corporate event planners"
        canonicalPath="/about"
        structuredData={{
          '@context': 'https://schema.org',
          '@type': 'AboutPage',
          name: 'About Arzu Event',
          description: aboutContent.heroSubtitle,
          url: 'https://arzuevent.com/about'
        }}
      />

      {/* 1. LUXURY EDITORIAL HERO */}
      <section className="relative py-16 sm:py-24 overflow-hidden bg-gradient-to-b from-sky-100/75 via-ivory-100 to-white border-b border-blue-200/60">
        <div className="absolute inset-0 bg-editorial-grid opacity-70 pointer-events-none" />
        <div className="absolute -top-28 right-1/4 w-[28rem] h-[28rem] rounded-full bg-sky-300/25 blur-3xl pointer-events-none" />
        <div className="absolute -bottom-32 left-1/4 w-[26rem] h-[26rem] rounded-full bg-blue-300/20 blur-3xl pointer-events-none" />

        <div className="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10 text-center">
          <div className="inline-flex items-center gap-2.5 px-4 py-1.5 rounded-full border border-blue-200 bg-white/95 backdrop-blur-sm shadow-sm mb-6">
            <span className="w-2 h-2 rounded-full bg-blue-600 animate-pulse" />
            <span className="text-[11px] uppercase tracking-[0.22em] text-blue-700 font-bold">
              {aboutContent.heroEyebrow}
            </span>
          </div>

          <h1 className="font-serif text-4xl sm:text-6xl lg:text-7xl font-bold text-charcoal-950 tracking-tight mb-5">
            {aboutContent.heroTitle}
          </h1>

          <p className="font-serif italic text-xl sm:text-3xl font-semibold gold-gradient-text mb-6 max-w-3xl mx-auto leading-snug">
            {aboutContent.heroSubtitle}
          </p>

          <p className="text-charcoal-700 text-sm sm:text-base max-w-2xl mx-auto leading-relaxed mb-7">
            {aboutContent.heroSummary ||
              'Headquartered in Kolkata and serving clients across India since 2016 — blending formal hospitality heritage, creative design vision, and dedicated on-site execution.'}
          </p>

          <div className="flex flex-col sm:flex-row items-center justify-center gap-3 sm:gap-3.5 mb-8">
            <button
              type="button"
              onClick={() => onOpenQuote?.()}
              className="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-7 py-3.5 rounded-full bg-gradient-to-r from-blue-600 to-sky-500 hover:from-blue-700 hover:to-blue-600 text-white text-xs sm:text-sm font-bold uppercase tracking-wider shadow-lg shadow-blue-600/25 transition-all hover:-translate-y-0.5"
            >
              <CalendarHeart className="w-4 h-4" />
              <span>Plan Your Celebration</span>
            </button>
            <a
              href="#leadership"
              className="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-full bg-white hover:bg-sky-50 border border-blue-200 text-blue-800 text-xs sm:text-sm font-bold uppercase tracking-wider shadow-sm transition-all hover:-translate-y-0.5"
            >
              <span>Meet Our Leadership</span>
              <ArrowRight className="w-4 h-4" />
            </a>
          </div>

          {/* Mobile & Desktop Quick Section Jump Strip */}
          <div className="flex overflow-x-auto no-scrollbar sm:flex-wrap sm:justify-center items-center gap-2 -mx-4 px-4 sm:mx-0 sm:px-0 pb-1 sm:pb-0 mb-8">
            {[
              { label: 'Story', href: '#story' },
              { label: 'Founders', href: '#leadership' },
              { label: 'Mission & Vision', href: '#mission-vision' },
              { label: 'What We Do', href: '#what-we-do' },
              { label: 'Why Us', href: '#why-choose' },
              { label: 'Values', href: '#core-values' },
              { label: 'Office', href: '#office-presence' }
            ].map((anchor) => (
              <a
                key={anchor.href}
                href={anchor.href}
                className="shrink-0 px-3.5 py-1.5 rounded-full bg-white/90 hover:bg-blue-600 text-charcoal-800 hover:text-white border border-blue-200 text-[11px] font-bold transition-colors shadow-xs whitespace-nowrap"
              >
                {anchor.label}
              </a>
            ))}
          </div>

          {/* Floating Glassmorphic Highlight Strip */}
          <div className="bg-white/90 backdrop-blur-md border border-blue-200/80 rounded-3xl p-4 sm:p-6 shadow-[0_20px_50px_-15px_rgba(37,99,235,0.16)] max-w-4xl mx-auto">
            <div className="grid grid-cols-2 sm:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-blue-100">
              <div className="px-4 py-2 sm:py-1">
                <div className="font-serif text-2xl sm:text-3xl font-bold gold-gradient-text">2016</div>
                <div className="text-[11px] uppercase tracking-wider text-charcoal-700 font-semibold mt-1">
                  Established Year
                </div>
              </div>
              <div className="px-4 py-2 sm:py-1">
                <div className="font-serif text-2xl sm:text-3xl font-bold gold-gradient-text">Kolkata</div>
                <div className="text-[11px] uppercase tracking-wider text-charcoal-700 font-semibold mt-1">
                  Corporate HQ
                </div>
              </div>
              <div className="px-4 py-2 sm:py-1">
                <div className="font-serif text-2xl sm:text-3xl font-bold gold-gradient-text">Pan India</div>
                <div className="text-[11px] uppercase tracking-wider text-charcoal-700 font-semibold mt-1">
                  Service Coverage
                </div>
              </div>
              <div className="px-4 py-2 sm:py-1">
                <div className="font-serif text-2xl sm:text-3xl font-bold gold-gradient-text">Hospitality</div>
                <div className="text-[11px] uppercase tracking-wider text-charcoal-700 font-semibold mt-1">
                  Hotel Mgmt Roots
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>

      {/* 2. WHO WE ARE & OUR JOURNEY */}
      <section id="story" className="py-14 sm:py-24 bg-white border-b border-champagne-200 scroll-mt-24">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="grid grid-cols-1 lg:grid-cols-12 gap-8 sm:gap-10 lg:gap-14 items-start">
            {/* Left: Who We Are */}
            <div className="lg:col-span-7 min-w-0">
              <div className="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-sky-50 border border-blue-200 text-[11px] uppercase tracking-[0.2em] text-blue-700 font-bold mb-4">
                <Sparkles className="w-3.5 h-3.5 text-blue-600" />
                <span>{aboutContent.whoWeAreEyebrow || 'Who We Are'}</span>
              </div>

              <h2 className="font-serif text-3xl sm:text-5xl font-bold text-charcoal-950 mb-5 sm:mb-6 leading-[1.15]">
                {aboutContent.whoWeAreTitle || 'Creating Experiences That Become Cherished Memories'}
              </h2>

              <div className="space-y-4 text-charcoal-800 text-sm sm:text-base leading-relaxed">
                {whoWeAreParagraphs.map((para, idx) => (
                  <p key={idx}>{para}</p>
                ))}
              </div>

              {/* Stylized Signature Callout */}
              <div className="mt-7 sm:mt-8 relative pl-5 sm:pl-6 py-4 sm:py-5 pr-5 sm:pr-6 rounded-2xl bg-gradient-to-r from-sky-50 via-blue-50/60 to-white border border-blue-200/80 shadow-sm">
                <div className="absolute left-0 top-3 bottom-3 w-1.5 rounded-r-full bg-gradient-to-b from-sky-400 to-blue-600" />
                <p className="font-serif italic text-base sm:text-xl font-semibold text-blue-950 leading-relaxed">
                  &ldquo;{aboutContent.whoWeAreQuote ||
                    "At Arzu Event, we don't just organise events — we create experiences that become cherished memories."}&rdquo;
                </p>
              </div>
            </div>

            {/* Right: Our Journey Timeline Card */}
            <div className="lg:col-span-5 min-w-0 dark-stage-card rounded-[2rem] p-6 sm:p-9 relative overflow-hidden">
              <div className="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-white border border-blue-200 text-[11px] uppercase tracking-[0.2em] text-blue-700 font-bold mb-4 shadow-sm">
                {aboutContent.journeyEyebrow || 'Our Journey'}
              </div>

              <h3 className="font-serif text-2xl sm:text-3xl font-bold text-charcoal-950 mb-6 leading-snug">
                {aboutContent.storyTitle}
              </h3>

              {/* Vertical Milestone Rail */}
              <div className="relative pl-6 space-y-5 sm:space-y-6 before:content-[''] before:absolute before:left-[7px] before:top-2 before:bottom-2 before:w-0.5 before:bg-gradient-to-b before:from-blue-500 before:via-sky-400 before:to-blue-200">
                {journeyMilestones.map((m, mIdx) => {
                  const dotColor = mIdx === 0 ? 'bg-blue-600' : mIdx === 1 ? 'bg-sky-500' : 'bg-blue-400';
                  return (
                    <div key={mIdx} className="relative">
                      <span className={`absolute -left-6 top-1.5 w-4 h-4 rounded-full ${dotColor} ring-4 ring-white shadow`} />
                      <div className="text-[11px] uppercase tracking-wider font-bold text-blue-700 mb-1">
                        {m.badge}
                      </div>
                      <p className="text-sm text-charcoal-800 leading-relaxed">
                        {m.text}
                      </p>
                    </div>
                  );
                })}
              </div>

              <div className="grid grid-cols-2 gap-3.5 pt-6 mt-6 border-t border-blue-200/70">
                <div className="bg-white rounded-2xl p-4 border border-blue-100 shadow-sm">
                  <div className="font-serif text-lg sm:text-xl font-bold text-blue-700">
                    {aboutContent.storyStat1Value || 'Since 2016'}
                  </div>
                  <div className="text-[11px] text-charcoal-700 font-medium mt-0.5">
                    {aboutContent.storyStat1Label || 'Kolkata HQ • Hospitality Heritage'}
                  </div>
                </div>
                <div className="bg-white rounded-2xl p-4 border border-blue-100 shadow-sm">
                  <div className="font-serif text-lg sm:text-xl font-bold text-blue-700">
                    {aboutContent.storyStat2Value || 'Pan India'}
                  </div>
                  <div className="text-[11px] text-charcoal-700 font-medium mt-0.5">
                    {aboutContent.storyStat2Label || 'Event & Wedding Coverage'}
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>

      {/* 3. MEET OUR LEADERSHIP */}
      <section
        id="leadership"
        className="py-16 sm:py-24 bg-gradient-to-b from-sky-50/70 via-ivory-100 to-ivory-100 border-b border-champagne-200 scroll-mt-24"
      >
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="text-center max-w-3xl mx-auto mb-14">
            <div className="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-white border border-blue-200 text-[11px] uppercase tracking-[0.2em] text-blue-700 font-bold mb-3 shadow-sm">
              <Award className="w-3.5 h-3.5 text-blue-600" />
              <span>Leadership Team</span>
            </div>
            <h2 className="font-serif text-3xl sm:text-5xl font-bold text-charcoal-950 mb-4">
              Meet Our Leadership
            </h2>
            <p className="text-charcoal-700 text-sm sm:text-base leading-relaxed">
              Behind Arzu Event is a leadership team that brings together strategic management, hospitality
              expertise, creative planning and professional event execution.
            </p>
          </div>

          <div className="grid grid-cols-1 lg:grid-cols-2 gap-7 lg:gap-10">
            {leaders.map((leader, idx) => {
              const bioList = Array.isArray(leader.bio) ? leader.bio : [];
              const isExpanded = Boolean(expandedLeaders[idx]);
              return (
              <article
                key={idx}
                className="group luxury-card luxury-card-hover rounded-[2rem] overflow-hidden flex flex-col relative"
              >
                {/* Top Royal-to-Sky Accent Strip */}
                <div className="h-1.5 bg-gradient-to-r from-sky-400 via-blue-600 to-indigo-600" />

                {/* Profile Header */}
                <div className="p-5 sm:p-8 flex flex-col sm:flex-row gap-5 sm:gap-6 items-center sm:items-start bg-gradient-to-br from-sky-50/90 via-white to-blue-50/40 border-b border-blue-100 relative">
                  <div className="relative shrink-0">
                    <div className="absolute -inset-1.5 rounded-[1.4rem] bg-gradient-to-br from-sky-300/60 to-blue-500/40 blur-sm opacity-70 group-hover:opacity-100 transition-opacity" />
                    <div className="relative w-32 h-40 sm:w-44 sm:h-52 rounded-2xl overflow-hidden ring-4 ring-white shadow-lg bg-sky-100">
                      <img
                        src={leader.image}
                        alt={`${leader.name} — ${leader.role}`}
                        className="w-full h-full object-cover object-top transition-transform duration-500 group-hover:scale-105"
                        loading="lazy"
                      />
                    </div>
                  </div>

                  <div className="text-center sm:text-left pt-1">
                    <span className="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-blue-600 text-white text-[10px] font-bold uppercase tracking-widest mb-2.5 shadow-sm">
                      <Star className="w-3 h-3 fill-white" />
                      {leader.role}
                    </span>

                    <h3 className="font-serif text-2xl sm:text-3xl font-bold text-charcoal-950 mb-1.5">
                      {leader.name}
                    </h3>

                    <div className="inline-flex items-center justify-center sm:justify-start gap-2 text-xs sm:text-sm font-semibold text-blue-800 mb-2.5">
                      <GraduationCap className="w-4 h-4 text-blue-600 shrink-0" />
                      <span>{leader.qualification}</span>
                    </div>

                    {leader.experience && (
                      <div className="text-[11px] sm:text-xs text-charcoal-800 bg-white/95 border border-blue-200/80 rounded-xl px-3.5 py-2 shadow-sm inline-block">
                        {leader.experience}
                      </div>
                    )}
                  </div>
                </div>

                {/* Biography (Collapsible after lead intro on small phones for crisp scannability) */}
                <div className="p-5 sm:p-8 space-y-3 text-sm sm:text-base text-charcoal-800 leading-relaxed flex-1 bg-white">
                  {bioList.map((para, pIdx) => (
                    <p
                      key={pIdx}
                      className={!isExpanded && pIdx > 0 ? 'hidden sm:block' : 'block'}
                    >
                      {para}
                    </p>
                  ))}
                  {bioList.length > 1 && (
                    <button
                      type="button"
                      onClick={() =>
                        setExpandedLeaders((prev) => ({ ...prev, [idx]: !prev[idx] }))
                      }
                      className="sm:hidden inline-flex items-center gap-1 text-xs font-bold text-blue-700 hover:text-blue-900 pt-1"
                    >
                      <span>{isExpanded ? 'Show Less' : 'Read Full Biography'}</span>
                      <ArrowRight className={`w-3.5 h-3.5 transition-transform ${isExpanded ? '-rotate-90' : 'rotate-90'}`} />
                    </button>
                  )}
                </div>
              </article>
              );
            })}
          </div>
        </div>
      </section>

      {/* 4. OUR MISSION & OUR VISION */}
      <section id="mission-vision" className="py-14 sm:py-20 bg-white border-b border-champagne-200 scroll-mt-24">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="grid grid-cols-1 md:grid-cols-2 gap-6 sm:gap-8">
            <div className="group luxury-card luxury-card-hover rounded-[2rem] p-8 sm:p-10 relative overflow-hidden bg-gradient-to-br from-sky-50/90 via-white to-blue-50/40">
              <Compass className="w-28 h-28 text-blue-500/[0.06] absolute -right-4 -bottom-4 pointer-events-none transition-transform duration-500 group-hover:scale-110" />
              <div className="w-14 h-14 rounded-2xl bg-gradient-to-br from-blue-600 to-sky-500 text-white flex items-center justify-center mb-6 shadow-md shadow-blue-500/20">
                <Compass className="w-6 h-6" />
              </div>
              <div className="text-[11px] uppercase tracking-[0.22em] font-bold text-blue-700 mb-1.5">
                Purpose & Direction
              </div>
              <h2 className="font-serif text-2xl sm:text-3xl font-bold text-charcoal-950 mb-4">
                {aboutContent.missionTitle || 'Our Mission'}
              </h2>
              <p className="text-charcoal-800 text-sm sm:text-base leading-relaxed relative z-10">
                {aboutContent.missionDesc}
              </p>
            </div>

            <div className="group luxury-card luxury-card-hover rounded-[2rem] p-8 sm:p-10 relative overflow-hidden bg-gradient-to-br from-blue-50/80 via-white to-sky-50/60">
              <Eye className="w-28 h-28 text-blue-500/[0.06] absolute -right-4 -bottom-4 pointer-events-none transition-transform duration-500 group-hover:scale-110" />
              <div className="w-14 h-14 rounded-2xl bg-gradient-to-br from-indigo-600 to-blue-500 text-white flex items-center justify-center mb-6 shadow-md shadow-blue-500/20">
                <Eye className="w-6 h-6" />
              </div>
              <div className="text-[11px] uppercase tracking-[0.22em] font-bold text-blue-700 mb-1.5">
                Looking Ahead
              </div>
              <h2 className="font-serif text-2xl sm:text-3xl font-bold text-charcoal-950 mb-4">
                {aboutContent.visionTitle || 'Our Vision'}
              </h2>
              <p className="text-charcoal-800 text-sm sm:text-base leading-relaxed relative z-10">
                {aboutContent.visionDesc}
              </p>
            </div>
          </div>
        </div>
      </section>

      {/* 5. WHAT WE DO */}
      <section id="what-we-do" className="py-14 sm:py-24 bg-ivory-100 border-b border-champagne-200 scroll-mt-24">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-12">
            <div>
              <div className="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-white border border-blue-200 text-[11px] uppercase tracking-[0.2em] text-blue-700 font-bold mb-3 shadow-sm">
                Our Expertise
              </div>
              <h2 className="font-serif text-3xl sm:text-5xl font-bold text-charcoal-950">
                What We Do
              </h2>
            </div>
            <Link
              to="/services"
              className="inline-flex items-center gap-2 px-6 py-3 rounded-full bg-gradient-to-r from-blue-600 to-sky-500 hover:from-blue-700 hover:to-blue-600 text-white text-xs font-bold uppercase tracking-wider shadow-md shadow-blue-600/20 transition-all hover:-translate-y-0.5 self-start md:self-auto"
            >
              <span>Explore All Services</span>
              <ArrowUpRight className="w-4 h-4" />
            </Link>
          </div>

          <div className="flex items-center justify-between md:hidden text-[11px] font-bold text-blue-700 mb-2">
            <span>Our Services</span>
            <span>Swipe →</span>
          </div>

          <div className="flex overflow-x-auto snap-x snap-mandatory gap-4 pb-3 -mx-4 px-4 md:mx-0 md:px-0 md:pb-0 md:grid md:grid-cols-2 md:gap-8 no-scrollbar">
            {whatWeDo.map((item, idx) => {
              const IconComp = serviceIcons[idx % serviceIcons.length];
              const numLabel = String(idx + 1).padStart(2, '0');
              return (
                <div
                  key={idx}
                  className="w-[84%] max-w-[340px] shrink-0 snap-center md:w-auto md:max-w-none group luxury-card luxury-card-hover rounded-[2rem] p-6 sm:p-9 relative overflow-hidden"
                >
                  <span className="font-serif text-6xl font-bold text-blue-500/[0.08] absolute right-6 top-4 select-none pointer-events-none group-hover:text-blue-500/[0.14] transition-colors">
                    {numLabel}
                  </span>

                  <div className="flex items-start gap-5 relative z-10">
                    <div className="w-14 h-14 rounded-2xl bg-gradient-to-br from-sky-50 to-blue-100 border border-blue-200 flex items-center justify-center shrink-0 group-hover:from-blue-600 group-hover:to-sky-500 group-hover:text-white transition-all duration-300 shadow-sm">
                      <IconComp className="w-6 h-6 text-blue-600 group-hover:text-white transition-colors" />
                    </div>
                    <div>
                      <div className="text-[10px] uppercase tracking-[0.2em] font-bold text-blue-600 mb-1">
                        Division {numLabel}
                      </div>
                      <h3 className="font-serif text-xl sm:text-2xl font-bold text-charcoal-950 mb-2.5">
                        {item.title}
                      </h3>
                      <p className="text-charcoal-800 text-sm sm:text-base leading-relaxed">
                        {item.desc}
                      </p>
                    </div>
                  </div>
                </div>
              );
            })}
          </div>
        </div>
      </section>

      {/* 6. WHY CHOOSE ARZU EVENT */}
      <section id="why-choose" className="py-14 sm:py-24 bg-white border-b border-champagne-200 scroll-mt-24">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="text-center max-w-2xl mx-auto mb-14">
            <div className="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-sky-50 border border-blue-200 text-[11px] uppercase tracking-[0.2em] text-blue-700 font-bold mb-3">
              The Arzu Standard
            </div>
            <h2 className="font-serif text-3xl sm:text-5xl font-bold text-charcoal-950">
              Why Choose Arzu Event?
            </h2>
          </div>

          <div className="flex items-center justify-between sm:hidden text-[11px] font-bold text-blue-700 mb-2">
            <span>Key Advantages</span>
            <span>Swipe →</span>
          </div>

          <div className="flex overflow-x-auto snap-x snap-mandatory gap-3.5 pb-3 -mx-4 px-4 sm:mx-0 sm:px-0 sm:pb-0 sm:grid sm:grid-cols-2 lg:grid-cols-3 sm:gap-6 no-scrollbar">
            {whyChoose.map((point, idx) => {
              const numLabel = String(idx + 1).padStart(2, '0');
              const isFeaturedLast = idx === whyChoose.length - 1 && whyChoose.length % 3 === 1;
              return (
                <div
                  key={idx}
                  className={`w-[80%] max-w-[300px] shrink-0 snap-start sm:w-auto sm:max-w-none group rounded-3xl p-5 sm:p-7 bg-gradient-to-br from-sky-50/70 via-white to-blue-50/40 border border-blue-200/75 hover:border-blue-400 shadow-sm hover:shadow-md transition-all duration-300 ${
                    isFeaturedLast ? 'lg:col-span-3' : ''
                  }`}
                >
                  <div className="flex items-start gap-4">
                    <div className="w-10 h-10 rounded-xl bg-white border border-blue-200 text-blue-700 font-serif font-bold text-sm flex items-center justify-center shrink-0 shadow-sm group-hover:bg-blue-600 group-hover:text-white group-hover:border-blue-600 transition-colors">
                      {numLabel}
                    </div>
                    <div className="flex-1">
                      <div className="flex items-center gap-2 mb-1.5">
                        <h3 className="font-serif text-lg sm:text-xl font-bold text-charcoal-950">
                          {point.title}
                        </h3>
                        <CheckCircle2 className="w-4 h-4 text-blue-600 shrink-0 opacity-80" />
                      </div>
                      <p className="text-charcoal-800 text-sm sm:text-base leading-relaxed">
                        {point.desc}
                      </p>
                    </div>
                  </div>
                </div>
              );
            })}
          </div>
        </div>
      </section>

      {/* 7. OUR CORE VALUES */}
      <section id="core-values" className="py-14 sm:py-24 bg-gradient-to-b from-sky-50/60 to-ivory-100 border-b border-champagne-200 scroll-mt-24">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="text-center max-w-2xl mx-auto mb-14">
            <div className="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-white border border-blue-200 text-[11px] uppercase tracking-[0.2em] text-blue-700 font-bold mb-3 shadow-sm">
              {aboutContent.valuesEyebrow || 'Our Core Values'}
            </div>
            <h2 className="font-serif text-3xl sm:text-5xl font-bold text-charcoal-950">
              {aboutContent.valuesTitle || 'Principles That Define Every Celebration'}
            </h2>
          </div>

          <div className="flex items-center justify-between sm:hidden text-[11px] font-bold text-blue-700 mb-2">
            <span>5 Core Pillars</span>
            <span>Swipe →</span>
          </div>

          <div className="flex overflow-x-auto snap-x snap-mandatory gap-3.5 pb-3 -mx-4 px-4 sm:mx-0 sm:px-0 sm:pb-0 sm:grid sm:grid-cols-2 lg:grid-cols-5 sm:gap-5 no-scrollbar">
            {coreValues.map((val, idx) => {
              const IconComp = valueIcons[idx % valueIcons.length];
              return (
                <div
                  key={idx}
                  className="w-[74%] max-w-[260px] shrink-0 snap-start sm:w-auto sm:max-w-none group luxury-card luxury-card-hover rounded-3xl p-5 sm:p-6 flex flex-col justify-between relative overflow-hidden"
                >
                  <div>
                    <div className="w-12 h-12 rounded-2xl bg-gradient-to-br from-blue-600 to-sky-500 text-white flex items-center justify-center mb-5 shadow-md shadow-blue-500/20 group-hover:scale-105 transition-transform">
                      <IconComp className="w-5 h-5" />
                    </div>
                    <h3 className="font-serif text-xl font-bold text-charcoal-950 mb-2.5">
                      {val.title}
                    </h3>
                    <p className="text-charcoal-800 text-sm leading-relaxed">{val.desc}</p>
                  </div>
                  <div className="mt-5 h-1 w-8 group-hover:w-16 rounded-full bg-gradient-to-r from-blue-600 to-sky-400 transition-all duration-300" />
                </div>
              );
            })}
          </div>
        </div>
      </section>

      {/* 8. OUR PRESENCE & CORPORATE HEADQUARTERS */}
      <section id="office-presence" className="py-14 sm:py-24 bg-white scroll-mt-24">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="rounded-[2.25rem] bg-gradient-to-br from-sky-100/70 via-white to-blue-50/90 border border-blue-200/90 p-7 sm:p-11 lg:p-14 shadow-[0_24px_60px_-20px_rgba(37,99,235,0.14)] relative overflow-hidden">
            <div className="absolute inset-0 bg-editorial-grid opacity-45 pointer-events-none" />

            <div className="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-center relative z-10">
              <div className="lg:col-span-7">
                <div className="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-white border border-blue-200 text-[11px] uppercase tracking-[0.2em] text-blue-700 font-bold mb-4 shadow-sm">
                  <Globe className="w-3.5 h-3.5 text-blue-600" />
                  <span>Our Presence</span>
                </div>

                <h2 className="font-serif text-3xl sm:text-4xl lg:text-[2.6rem] font-bold text-charcoal-950 mb-4 leading-tight">
                  {aboutContent.presenceTitle || 'Rooted in Kolkata. Creating Experiences Across India.'}
                </h2>

                <p className="text-charcoal-800 text-sm sm:text-base leading-relaxed mb-7 max-w-2xl">
                  {aboutContent.presenceDesc}
                </p>

                {Array.isArray(presenceCities) && presenceCities.length > 0 && (
                  <div>
                    <div className="text-[11px] uppercase tracking-[0.2em] font-bold text-blue-700 mb-3">
                      Key Service Destinations
                    </div>
                    <div className="flex flex-wrap gap-2.5">
                      {presenceCities.map((city) => (
                        <span
                          key={city}
                          className="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-white border border-blue-200 hover:border-blue-400 text-xs font-semibold text-blue-800 shadow-sm transition-colors"
                        >
                          <MapPin className="w-3.5 h-3.5 text-blue-600" />
                          {city}
                        </span>
                      ))}
                    </div>
                  </div>
                )}
              </div>

              <div className="lg:col-span-5 bg-white/95 backdrop-blur-sm rounded-3xl border border-blue-200 p-7 sm:p-8 shadow-lg shadow-blue-900/5 space-y-5">
                <div className="pb-4 border-b border-blue-100">
                  <div className="text-[11px] uppercase tracking-[0.22em] font-bold text-blue-600">
                    Arzu Event • Corporate Office
                  </div>
                  <div className="font-serif text-xl font-bold text-charcoal-950 mt-0.5">
                    Your Vision. Our Expertise.
                  </div>
                </div>

                <div className="flex items-start gap-3.5">
                  <div className="w-9 h-9 rounded-xl bg-sky-50 border border-blue-200 flex items-center justify-center shrink-0">
                    <Building2 className="w-4 h-4 text-blue-600" />
                  </div>
                  <div>
                    <div className="text-[10px] uppercase tracking-wider font-bold text-blue-700">
                      Corporate Address
                    </div>
                    <p className="text-sm text-charcoal-900 font-medium mt-0.5 leading-snug">{address}</p>
                  </div>
                </div>

                <div className="flex items-start gap-3.5">
                  <div className="w-9 h-9 rounded-xl bg-sky-50 border border-blue-200 flex items-center justify-center shrink-0">
                    <Phone className="w-4 h-4 text-blue-600" />
                  </div>
                  <div>
                    <div className="text-[10px] uppercase tracking-wider font-bold text-blue-700">
                      Contact Us
                    </div>
                    <div className="text-sm text-charcoal-900 font-semibold mt-0.5 flex flex-wrap gap-x-4 gap-y-1">
                      <a
                        href={`tel:${primaryPhone.replace(/[^+\d]/g, '')}`}
                        className="hover:text-blue-700 transition-colors"
                      >
                        {primaryPhone}
                      </a>
                      <a
                        href={`tel:${secondaryPhone.replace(/[^+\d]/g, '')}`}
                        className="hover:text-blue-700 transition-colors"
                      >
                        {secondaryPhone}
                      </a>
                    </div>
                  </div>
                </div>

                <div className="flex items-start gap-3.5">
                  <div className="w-9 h-9 rounded-xl bg-sky-50 border border-blue-200 flex items-center justify-center shrink-0">
                    <Globe className="w-4 h-4 text-blue-600" />
                  </div>
                  <div>
                    <div className="text-[10px] uppercase tracking-wider font-bold text-blue-700">
                      Service Coverage
                    </div>
                    <p className="text-sm text-charcoal-900 font-semibold mt-0.5">Pan India</p>
                  </div>
                </div>

                <div className="pt-2 grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                  <button
                    type="button"
                    onClick={() => onOpenQuote?.()}
                    className="inline-flex items-center justify-center gap-1.5 px-4 py-3 rounded-xl bg-gradient-to-r from-blue-600 to-sky-500 hover:from-blue-700 hover:to-blue-600 text-white text-xs font-bold uppercase tracking-wider shadow-sm transition-all"
                  >
                    <span>Get Quote</span>
                    <Sparkles className="w-3.5 h-3.5" />
                  </button>
                  <Link
                    to="/contact"
                    className="inline-flex items-center justify-center gap-1.5 px-4 py-3 rounded-xl bg-sky-50 hover:bg-sky-100 border border-blue-200 text-blue-800 text-xs font-bold uppercase tracking-wider transition-colors"
                  >
                    <span>Contact Page</span>
                    <ArrowUpRight className="w-3.5 h-3.5" />
                  </Link>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>

      {/* 8.5 CONNECTED JOURNEY BRIDGE */}
      <JourneyBridge current="about" />

      {/* 9. FINAL CTA BANNER */}
      <ReadyCtaBanner
        onOpenQuote={onOpenQuote}
        eyebrow={aboutContent.ctaEyebrow}
        title={aboutContent.ctaTitle}
        subtitle={aboutContent.ctaSubtitle}
      />
    </div>
  );
}
