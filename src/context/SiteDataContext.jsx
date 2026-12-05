import React, { createContext, useContext, useEffect, useState } from 'react';
import {
  COMPANY_INFO,
  SERVICES,
  PACKAGES,
  SERVICE_MATRIX,
  WORK_PROCESS,
  FAQS,
  PRESENCE_CITIES
} from '../data/mockData';
import { fetchSiteContent } from '../api/client';

const DEFAULT_HOME_CONTENT = {
  heroTitlePrefix: 'Where We Craft Every Moment Into a',
  heroTitleHighlight: 'Masterpiece',
  heroSubtitle:
    'From high-stakes corporate summits and product launches to royal destination weddings, we unite architectural design with military-grade execution.',
  heroScenes: [
    {
      src: '/assets/hero-pataka.jpg',
      webp: '/assets/hero-pataka.webp',
      alt: 'Grand palace wedding celebration with cold pyro sparklers and illuminated architecture',
      label: '01 • Pataka Cold Pyro & Palace Celebration',
      effect: 'pyro'
    },
    {
      src: '/assets/hero-baraat.jpg',
      webp: '/assets/hero-baraat.webp',
      alt: 'Royal Indian baraat procession with traditional band and festive lighting',
      label: '02 • Royal Indian Band Party & Baraat',
      effect: 'petals'
    },
    {
      src: '/assets/hero-party.jpg',
      webp: '/assets/hero-party.webp',
      alt: 'High-energy live concert stage and gala dancefloor lighting production',
      label: '03 • High-Energy Concert & Gala Dancefloor',
      effect: 'confetti'
    },
    {
      src: '/assets/hero-awards.jpg',
      webp: '/assets/hero-awards.webp',
      alt: 'Corporate summit keynote stage and awards gala production',
      label: '04 • Corporate Summit & Product Launch',
      effect: 'none'
    }
  ],
  trustEyebrow: 'The ARZU Standard',
  trustTitle: 'Why Discerning Hosts & Enterprises Trust Us',
  trustSubtitle:
    'Exceptional events happen by relentless planning, creative passion, and technical precision.',
  trustImage:
    'https://images.unsplash.com/photo-1511795409834-ef04bbd61622?auto=format&fit=crop&w=1200&q=80',
  trustStatNumber: '650+',
  trustStatText: 'Signature events orchestrated with zero unmanaged delays',
  trustPillars: [
    {
      title: 'In-House Staging & Production Unit',
      desc: 'No third-party markups or coordination delays. We own professional line arrays, intelligent trussing, and scenic fabrication.'
    },
    {
      title: 'Dedicated Host Shadow Coordinator',
      desc: 'A dedicated coordinator by your side all day to ensure hospitality, attire assistance, and timing run without stress.'
    },
    {
      title: 'Mandatory Weather & Tech Plan B',
      desc: 'Every outdoor venue has pre-engineered weatherproof backup structures and dual generator failovers.'
    }
  ]
};

const DEFAULT_DETAILED_PROCESS = [
  {
    step: '01',
    title: 'Discovery & Vision Alignment',
    timeline: 'Phase 1: Concept & Briefing',
    desc: 'Every great celebration begins with deep listening. We decode your aesthetic inclinations, cultural must-haves, hospitality expectations, and fiscal parameters.',
    deliverables: ['Comprehensive Event Brief', 'Preliminary Budget Range', 'Atmosphere & Mood Concept Alignment']
  },
  {
    step: '02',
    title: '3D Spatial Design & Transparent Budgeting',
    timeline: 'Phase 2: 3D Visualization',
    desc: 'Our architectural team produces realistic 3D spatial renders of your mandap, main stage, entrance arches, and table settings. You see the event before it is built.',
    deliverables: ['3D Staging & Floor Plan Renders', 'Material & Floral Sample Boards', 'Itemized Line-by-Line Budget']
  },
  {
    step: '03',
    title: 'Curation, Rehearsals & Production',
    timeline: 'Phase 3: Production Curation',
    desc: 'From coordinating celebrity performance contracts and menu tastings to sound checks and structural rigging, our team orchestrates every single detail.',
    deliverables: ['Minute-by-Minute Run-of-Show Schedule', 'Vendor SLA & Backup Generator Verification', 'Host Shadow Protocol Briefing']
  },
  {
    step: '04',
    title: 'Master Day-Of Floor Direction',
    timeline: 'Phase 4: Day-of Execution',
    desc: 'On the big day, our walkie-talkie-equipped floor controllers manage the run-down seamlessly. You sip champagne, receive compliments, and soak in your milestone.',
    deliverables: ['100% On-Time Cue Execution', 'VIP Guest Concierge & Luggage Transfers', 'Post-Event Inventory & Vendor Reconciliation']
  }
];

const DEFAULT_ABOUT_CONTENT = {
  heroEyebrow: 'Our Story & Heritage',
  heroTitle: 'Crafting Legends, One Celebration at a Time',
  heroSubtitle:
    'Founded with a conviction that true luxury lives in invisible details, ARZU EVENT has grown into a premier full-service event production agency.',
  storyEyebrow: 'The Inception',
  storyTitle: 'From Passionate Vision to Premier Event House',
  storyParagraph1:
    'What began as a boutique wedding decor atelier has transformed into a comprehensive production agency managing corporate conventions, royal destination nuptials across 6 states, and private celebrations for leading families.',
  storyParagraph2:
    'We observed that many event companies either lacked technical discipline or struggled with refined aesthetic harmony. ARZU EVENT bridges that gap by combining architectural design rigor with seamless hospitality.',
  storyImage:
    'https://images.unsplash.com/photo-1511578314322-379afb476865?auto=format&fit=crop&w=1200&q=80',
  storyStat1Value: '650+',
  storyStat1Label: 'Impeccably Executed Events',
  storyStat2Value: 'Pan-India',
  storyStat2Label: 'Destination Footprint',
  guaranteeTitle: 'Zero-Stress Guarantee',
  guaranteeDesc:
    'Our hosts are guests at their own celebration. We shoulder every operational detail.',
  valuesEyebrow: 'Guiding Ethos',
  valuesTitle: 'Our Principles of Craftsmanship',
  coreValues: [
    {
      title: 'Bespoke Originality',
      desc: 'No copy-paste decor or off-the-shelf themes. Every stage, mandap, and lighting cue is engineered specifically for your venue proportions.'
    },
    {
      title: 'Military Precision',
      desc: 'Minute-by-minute run-of-show cue sheets, dual backup generators, sound checks completed 3 hours before guest arrival, and zero last-minute chaos.'
    },
    {
      title: 'Radical Transparency',
      desc: 'Itemized pricing, direct vendor billing, no surprise invoices, and honest advisory on where to invest your budget for maximum visual impact.'
    }
  ],
  ctaEyebrow: 'Work With Us',
  ctaTitle: 'Ready To Craft Something Iconic?',
  ctaSubtitle:
    'Schedule a consultation with our event planning team to discuss your upcoming wedding or corporate event.'
};

const INITIAL_SITE_DATA = {
  companyInfo: COMPANY_INFO,
  presenceCities: PRESENCE_CITIES,
  homeContent: DEFAULT_HOME_CONTENT,
  services: SERVICES,
  packages: PACKAGES,
  serviceMatrix: SERVICE_MATRIX,
  workProcess: WORK_PROCESS,
  detailedProcess: DEFAULT_DETAILED_PROCESS,
  faqs: FAQS,
  aboutContent: DEFAULT_ABOUT_CONTENT
};

const SiteDataContext = createContext(INITIAL_SITE_DATA);

export function SiteDataProvider({ children }) {
  const [siteData, setSiteData] = useState(INITIAL_SITE_DATA);

  useEffect(() => {
    let mounted = true;
    fetchSiteContent().then((remote) => {
      if (!mounted || !remote) return;
      const mergedCompany = {
        ...COMPANY_INFO,
        ...(remote.company_info || {}),
        socials: {
          ...COMPANY_INFO.socials,
          ...(remote.company_info?.socials || {})
        }
      };
      setSiteData({
        companyInfo: mergedCompany,
        presenceCities:
          Array.isArray(remote.company_info?.presenceCities) && remote.company_info.presenceCities.length > 0
            ? remote.company_info.presenceCities
            : PRESENCE_CITIES,
        homeContent: {
          ...DEFAULT_HOME_CONTENT,
          ...(remote.home_content || {}),
          heroScenes:
            Array.isArray(remote.home_content?.heroScenes) && remote.home_content.heroScenes.length > 0
              ? remote.home_content.heroScenes
              : DEFAULT_HOME_CONTENT.heroScenes,
          trustPillars:
            Array.isArray(remote.home_content?.trustPillars) && remote.home_content.trustPillars.length > 0
              ? remote.home_content.trustPillars
              : DEFAULT_HOME_CONTENT.trustPillars
        },
        services:
          Array.isArray(remote.services) && remote.services.length > 0 ? remote.services : SERVICES,
        packages:
          Array.isArray(remote.packages) && remote.packages.length > 0 ? remote.packages : PACKAGES,
        serviceMatrix:
          Array.isArray(remote.service_matrix) && remote.service_matrix.length > 0
            ? remote.service_matrix
            : SERVICE_MATRIX,
        workProcess:
          Array.isArray(remote.work_process) && remote.work_process.length > 0
            ? remote.work_process
            : WORK_PROCESS,
        detailedProcess:
          Array.isArray(remote.detailed_process) && remote.detailed_process.length > 0
            ? remote.detailed_process
            : DEFAULT_DETAILED_PROCESS,
        faqs: Array.isArray(remote.faqs) && remote.faqs.length > 0 ? remote.faqs : FAQS,
        aboutContent: {
          ...DEFAULT_ABOUT_CONTENT,
          ...(remote.about_content || {}),
          coreValues:
            Array.isArray(remote.about_content?.coreValues) && remote.about_content.coreValues.length > 0
              ? remote.about_content.coreValues
              : DEFAULT_ABOUT_CONTENT.coreValues
        }
      });
    });
    return () => {
      mounted = false;
    };
  }, []);

  return <SiteDataContext.Provider value={siteData}>{children}</SiteDataContext.Provider>;
}

export function useSiteData() {
  return useContext(SiteDataContext);
}
