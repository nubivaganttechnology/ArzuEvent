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
  heroEyebrow: 'Established in 2016 • Based in Kolkata • Serving Across India',
  heroTitle: 'About Arzu Event',
  heroSubtitle: 'Turning Dreams into Experiences. Creating Memories for a Lifetime.',
  heroSummary:
    'Headquartered in Kolkata and serving clients across India since 2016 — blending formal hospitality heritage, creative design vision, and dedicated on-site execution.',
  whoWeAreEyebrow: 'Who We Are',
  whoWeAreTitle: 'Creating Experiences That Become Cherished Memories',
  whoWeAreParagraphs: [
    'Arzu Event is a professional event management and wedding planning company headquartered in Kolkata, West Bengal, offering comprehensive event management services across India.',
    'Established in 2016, Arzu Event brings together professional hospitality expertise, creative vision, meticulous planning and dedicated execution to transform ordinary occasions into extraordinary experiences.',
    'From elegant weddings and breathtaking destination weddings to sophisticated corporate gatherings and memorable social celebrations, we approach every event with passion, professionalism and attention to detail.',
    'We believe that every occasion tells a unique story. Our purpose is to understand your vision, bring your ideas to life and create experiences that reflect your personality, aspirations and expectations.'
  ],
  whoWeAreQuote:
    'At Arzu Event, we don\'t just organise events — we create experiences that become cherished memories.',
  journeyEyebrow: 'Our Journey',
  journeyMilestones: [
    {
      badge: '2016 • The Foundation',
      text: 'Established in 2016 under the leadership of Alauddin Sk and Sabana Azmi, uniting hospitality management expertise and dedicated event planning.'
    },
    {
      badge: 'Hospitality-First Approach',
      text: 'With a foundation rooted in hospitality, we combine creativity, personalised planning, professional coordination and service excellence.'
    },
    {
      badge: 'Kolkata to Pan India',
      text: 'Based in Kolkata and offering services across India, Arzu Event is committed to making every celebration distinctive, meaningful and memorable.'
    }
  ],
  storyEyebrow: 'Who We Are & Our Journey',
  storyTitle: 'A Journey of Passion, Professionalism and Excellence Since 2016',
  storyParagraph1:
    'Arzu Event is a professional event management and wedding planning company headquartered in Kolkata, West Bengal, offering comprehensive event management services across India. Established in 2016 under the leadership of Alauddin Sk and Sabana Azmi, Arzu Event brings together professional hospitality expertise, creative vision, meticulous planning and dedicated execution to transform ordinary occasions into extraordinary experiences.',
  storyParagraph2:
    'From elegant weddings and breathtaking destination weddings to sophisticated corporate gatherings and memorable social celebrations, we approach every event with passion, professionalism and attention to detail. We believe that every occasion tells a unique story — at Arzu Event, we don\'t just organise events, we create experiences that become cherished memories.',
  storyImage: '/assets/founder-alauddin.jpg',
  storyStat1Value: 'Since 2016',
  storyStat1Label: 'Kolkata HQ • Hospitality Heritage',
  storyStat2Value: 'Pan India',
  storyStat2Label: 'Event & Wedding Coverage',
  guaranteeTitle: 'Hospitality-Led Precision',
  guaranteeDesc:
    'Rooted in formal hotel management and 5-star hospitality training to deliver seamless guest experiences.',
  valuesEyebrow: 'Our Core Values',
  valuesTitle: 'Principles That Define Every Celebration',
  coreValues: [
    {
      title: 'Professionalism',
      desc: 'We believe in maintaining professional standards throughout every stage of event planning and execution.'
    },
    {
      title: 'Creativity',
      desc: 'We embrace fresh ideas and thoughtful concepts to make every celebration unique.'
    },
    {
      title: 'Integrity',
      desc: 'We value honesty, transparency and trust in our professional relationships.'
    },
    {
      title: 'Commitment',
      desc: 'We approach every event with dedication, responsibility and attention to detail.'
    },
    {
      title: 'Customer Satisfaction',
      desc: 'Our clients\' expectations and experiences remain at the heart of everything we do.'
    }
  ],
  missionTitle: 'Our Mission',
  missionDesc:
    'Our mission is to transform our clients\' visions into exceptional experiences through creative planning, professional management and dedicated execution. We strive to deliver personalised event solutions that reflect the individuality of every client while maintaining high standards of quality, professionalism and service excellence.',
  visionTitle: 'Our Vision',
  visionDesc:
    'Our vision is to become one of India\'s most trusted and respected event management companies, recognised for creativity, innovation, hospitality excellence and customer satisfaction. We aspire to create meaningful experiences, build lasting client relationships and continuously raise the standards of professional event management.',
  leaders: [
    {
      name: 'Alauddin Sk',
      role: 'Founder & Managing Director',
      qualification: 'BBM & MBA in Hotel Management',
      experience: '5 Years with Starwood Hotels & Resorts & Marriott',
      image: '/assets/founder-alauddin.jpg',
      bio: [
        'Alauddin Sk is the Founder and Managing Director of Arzu Event, bringing a strong academic foundation and professional experience in the hospitality and service industries.',
        'Holding a Bachelor of Business Management (BBM) and a Master of Business Administration (MBA) in Hotel Management, he gained five years of professional hospitality experience with renowned hospitality brands, including Starwood Hotels & Resorts and Marriott, before establishing Arzu Event in 2016.',
        'His professional background in hospitality has shaped the company\'s approach to service excellence, operational management and customer satisfaction. As Managing Director, he provides strategic leadership, oversees business operations and guides the company\'s growth, with a focus on maintaining professional standards and delivering exceptional client experiences. His vision is to establish Arzu Event as a trusted name in the Indian event management industry through innovation, professionalism and personalised service.'
      ]
    },
    {
      name: 'Sabana Azmi',
      role: 'Co-Founder & Managing Director',
      qualification: 'Wedding Planning & Event Execution',
      experience: 'Co-Founder Since 2016 • Execution & Coordination',
      image: '/assets/founder-sabana.jpg',
      bio: [
        'Sabana Azmi is the Co-Founder and Managing Director of Arzu Event and has been an integral part of the company\'s journey since its establishment in 2016.',
        'With a dedicated focus on wedding planning and event execution, she plays a key role in transforming creative concepts into beautifully coordinated celebrations. She leads the execution of wedding plans, ensuring that the various elements of each celebration come together through thoughtful coordination, careful planning and attention to detail.',
        'Her commitment to understanding clients\' expectations, personalised experiences and seamless event execution contributes to the company\'s approach to creating memorable celebrations. As Managing Director, she works towards ensuring that every wedding reflects the unique vision and aspirations of the client.'
      ]
    }
  ],
  whatWeDo: [
    {
      title: 'Wedding Planning & Management',
      desc: 'We bring your dream wedding to life through personalised planning, creative concepts and professional coordination. From intimate ceremonies to grand celebrations, we focus on making every moment special.'
    },
    {
      title: 'Destination Weddings',
      desc: 'Celebrate your love at a destination that reflects your dreams. Our destination wedding planning services bring together thoughtful arrangements, coordination and memorable experiences across India.'
    },
    {
      title: 'Corporate Events',
      desc: 'We provide professional event management solutions for corporate gatherings, conferences, business celebrations and formal occasions, with a focus on organisation, professionalism and brand representation.'
    },
    {
      title: 'Social Events & Celebrations',
      desc: 'From birthdays and anniversaries to private gatherings and special occasions, we help create personalised celebrations that bring people together and leave lasting memories.'
    }
  ],
  whyChoose: [
    {
      title: 'Established Since 2016',
      desc: 'A dedicated journey in event management and wedding planning.'
    },
    {
      title: 'Professional Hospitality Background',
      desc: 'Leadership supported by academic qualifications and experience with renowned hospitality brands.'
    },
    {
      title: 'Personalised Event Planning',
      desc: 'Every event is approached according to the client\'s unique requirements and vision.'
    },
    {
      title: 'Creative Approach',
      desc: 'Thoughtful concepts and attention to detail that make celebrations distinctive.'
    },
    {
      title: 'Dedicated Event Execution',
      desc: 'Professional planning, coordination and management throughout the event.'
    },
    {
      title: 'Pan India Services',
      desc: 'Event management solutions across India.'
    },
    {
      title: 'Client-Centric Philosophy',
      desc: 'A commitment to understanding expectations and creating meaningful experiences.'
    }
  ],
  presenceTitle: 'Rooted in Kolkata. Creating Experiences Across India.',
  presenceDesc:
    'With our corporate office located in Kolkata, Arzu Event offers wedding planning and event management services across India. Whether you are planning a celebration in your hometown or dreaming of a destination wedding elsewhere in India, we are committed to bringing your vision to life.',
  ctaEyebrow: 'Arzu Event • Your Vision. Our Expertise. Unforgettable Experiences.',
  ctaTitle: 'Let\'s Create Something Extraordinary',
  ctaSubtitle:
    'Every unforgettable celebration begins with an idea. Share your vision with us, and together we can transform it into an experience worth remembering.'
};

const getInitialLogo = () => {
  if (typeof document !== 'undefined') {
    const iconHref = document.head.querySelector('link[rel="icon"]')?.getAttribute('href');
    if (iconHref && iconHref.trim() !== '') {
      return iconHref.trim();
    }
  }
  return COMPANY_INFO.logo;
};

const INITIAL_SITE_DATA = {
  companyInfo: {
    ...COMPANY_INFO,
    logo: getInitialLogo()
  },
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
              : DEFAULT_ABOUT_CONTENT.coreValues,
          whoWeAreParagraphs:
            Array.isArray(remote.about_content?.whoWeAreParagraphs) &&
            remote.about_content.whoWeAreParagraphs.length > 0
              ? remote.about_content.whoWeAreParagraphs
              : DEFAULT_ABOUT_CONTENT.whoWeAreParagraphs,
          journeyMilestones:
            Array.isArray(remote.about_content?.journeyMilestones) &&
            remote.about_content.journeyMilestones.length > 0
              ? remote.about_content.journeyMilestones
              : DEFAULT_ABOUT_CONTENT.journeyMilestones,
          leaders:
            Array.isArray(remote.about_content?.leaders) && remote.about_content.leaders.length > 0
              ? remote.about_content.leaders
              : DEFAULT_ABOUT_CONTENT.leaders,
          whatWeDo:
            Array.isArray(remote.about_content?.whatWeDo) && remote.about_content.whatWeDo.length > 0
              ? remote.about_content.whatWeDo
              : DEFAULT_ABOUT_CONTENT.whatWeDo,
          whyChoose:
            Array.isArray(remote.about_content?.whyChoose) && remote.about_content.whyChoose.length > 0
              ? remote.about_content.whyChoose
              : DEFAULT_ABOUT_CONTENT.whyChoose
        }
      });
    });
    return () => {
      mounted = false;
    };
  }, []);

  useEffect(() => {
    const logoUrl = siteData?.companyInfo?.logo;
    if (!logoUrl || typeof document === 'undefined') return;
    const rels = ['icon', 'shortcut icon', 'apple-touch-icon'];
    rels.forEach((rel) => {
      let el = document.head.querySelector(`link[rel="${rel}"]`);
      if (!el) {
        el = document.createElement('link');
        el.setAttribute('rel', rel);
        document.head.appendChild(el);
      } else {
        el.removeAttribute('type');
      }
      el.setAttribute('href', logoUrl);
    });
  }, [siteData?.companyInfo?.logo]);

  return <SiteDataContext.Provider value={siteData}>{children}</SiteDataContext.Provider>;
}

export function useSiteData() {
  return useContext(SiteDataContext);
}
