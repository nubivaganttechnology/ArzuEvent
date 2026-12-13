import React from 'react';
import { Link } from 'react-router-dom';
import {
  Briefcase,
  Image as ImageIcon,
  Compass,
  Users,
  PhoneCall,
  ArrowUpRight,
  Layers
} from 'lucide-react';

const JOURNEY_CARDS = [
  {
    id: 'home',
    to: '/',
    eyebrow: 'Overview',
    title: 'Home Highlights',
    summary: 'Quick snapshot of our signature work, capabilities & client trust.',
    icon: Layers
  },
  {
    id: 'services',
    to: '/services',
    eyebrow: '01 • Offerings',
    title: 'Our Services',
    summary: 'Corporate MICE, royal weddings, destination celebrations & booking models.',
    icon: Briefcase
  },
  {
    id: 'gallery',
    to: '/gallery',
    eyebrow: '02 • Proof',
    title: 'Event Gallery',
    summary: 'Browse real event photos, 4K cinema teasers & verified client brands.',
    icon: ImageIcon
  },
  {
    id: 'process',
    to: '/process-faq',
    eyebrow: '03 • Execution',
    title: 'Process & FAQ',
    summary: '4-phase planning timeline, 3D venue design, timelines & transparent answers.',
    icon: Compass
  },
  {
    id: 'about',
    to: '/about',
    eyebrow: '04 • Heritage',
    title: 'About Arzu Event',
    summary: 'Established 2016 in Kolkata — meet our founders, mission & core values.',
    icon: Users
  },
  {
    id: 'contact',
    to: '/contact',
    eyebrow: '05 • Direct Connect',
    title: 'Contact & Map',
    summary: 'Book a 24-hour consultation, call, WhatsApp or visit our Kolkata office.',
    icon: PhoneCall
  }
];

export default function JourneyBridge({
  current = 'home',
  heading = 'Explore More Across Arzu Event',
  subheading = 'Jump straight to what you need — every stage from planning to execution is connected.'
}) {
  const items = JOURNEY_CARDS.filter((c) => c.id !== current).slice(0, 4);

  return (
    <section className="py-12 sm:py-16 bg-gradient-to-b from-white to-sky-50/60 border-t border-blue-200/70">
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div className="flex flex-col md:flex-row md:items-end justify-between gap-3 mb-8">
          <div>
            <span className="text-[11px] uppercase tracking-[0.24em] text-blue-700 font-bold block mb-1">
              Connected Experience
            </span>
            <h2 className="font-serif text-2xl sm:text-3xl font-bold text-slate-900">
              {heading}
            </h2>
          </div>
          <p className="text-xs sm:text-sm text-slate-600 max-w-md">
            {subheading}
          </p>
        </div>

        <div className="flex items-center justify-between sm:hidden text-[11px] font-bold text-blue-700 mb-2">
          <span>Quick Navigation</span>
          <span>Swipe →</span>
        </div>

        <div className="flex overflow-x-auto snap-x snap-mandatory gap-3.5 pb-2 -mx-4 px-4 sm:mx-0 sm:px-0 sm:pb-0 sm:grid sm:grid-cols-2 lg:grid-cols-4 sm:gap-5 no-scrollbar">
          {items.map((item) => {
            const Icon = item.icon;
            return (
              <Link
                key={item.id}
                to={item.to}
                className="w-[78%] max-w-[280px] shrink-0 snap-start sm:w-auto sm:max-w-none group luxury-card luxury-card-hover rounded-2xl p-5 flex flex-col justify-between bg-white"
              >
                <div>
                  <div className="flex items-center justify-between gap-2 mb-3.5">
                    <div className="w-10 h-10 rounded-xl bg-sky-50 border border-blue-200 flex items-center justify-center group-hover:bg-blue-600 group-hover:border-blue-600 transition-colors">
                      <Icon className="w-4 h-4 text-blue-600 group-hover:text-white transition-colors" />
                    </div>
                    <ArrowUpRight className="w-4 h-4 text-blue-500 group-hover:translate-x-0.5 group-hover:-translate-y-0.5 transition-transform" />
                  </div>
                  <div className="text-[10px] uppercase tracking-[0.2em] font-bold text-blue-600 mb-1">
                    {item.eyebrow}
                  </div>
                  <h3 className="font-serif text-lg font-bold text-slate-900 group-hover:text-blue-700 transition-colors mb-1.5">
                    {item.title}
                  </h3>
                  <p className="text-xs text-slate-600 leading-relaxed">
                    {item.summary}
                  </p>
                </div>

                <div className="mt-4 pt-3 border-t border-blue-100 text-[11px] font-bold uppercase tracking-wider text-blue-700 flex items-center gap-1">
                  <span>Open Page</span>
                  <ArrowUpRight className="w-3.5 h-3.5" />
                </div>
              </Link>
            );
          })}
        </div>
      </div>
    </section>
  );
}
