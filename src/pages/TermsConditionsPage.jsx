import React from 'react';
import LegalPageLayout from '../components/common/LegalPageLayout';
import { useSiteData } from '../context/SiteDataContext';

export default function TermsConditionsPage() {
  const { companyInfo } = useSiteData();

  const sections = [
    {
      heading: '1. Acceptance of Terms',
      body: [
        `By accessing this website (arzuevent.com), requesting a quotation, making a payment, or engaging ${companyInfo.name} ("Company", "We", "Us") for Corporate Events & MICE, Luxury & Destination Weddings, or Private & Social Celebrations, you ("Client") agree to be bound by these Terms & Conditions, governed by the Indian Contract Act, 1872 and applicable Indian laws.`
      ]
    },
    {
      heading: '2. Scope of Event Management Services',
      bullets: [
        'All deliverables, decor concepts, stage/AV specs, hospitality logistics, and timelines are governed strictly by the mutually signed Quotation / Work Order.',
        'Any additional services, last-minute stage/lighting additions, extra hotel rooms, extended venue hours, or guest-count increases beyond the approved quotation will be billed separately as add-on charges.',
        'Indicative quotes shared via online inquiry forms are subject to final venue inspection, technical feasibility, and date availability.'
      ]
    },
    {
      heading: '3. Pricing, GST & Payment Terms',
      bullets: [
        'Taxes & GST: All quoted event fees and packages are exclusive of applicable Goods & Services Tax (GST) unless explicitly stated otherwise. Any statutory revision in government tax rates prior to invoicing will apply at actuals.',
        'Booking Confirmation Milestone: A minimum 50% (or as specified in the approved quotation/proforma invoice — up to 80% for destination/hotel-blocked packages) advance payment is required to lock dates, venues, artists, and production inventory.',
        'Pre-Event & Final Settlement: Balance payment milestones must be cleared prior to event setup/check-in or as defined on the official invoice. Delays in milestone payments may pause vendor lock-ins or on-site mobilization.',
        'Authorized Payment Modes: Payments are accepted exclusively via official ARZU EVENT channels—Paytm Payment Gateway (UPI, Cards, NetBanking, Wallet), NEFT/RTGS, IMPS, or authorized cheque/demand draft against official tax/proforma invoices.'
      ]
    },
    {
      heading: '4. Client Responsibilities & Permissions',
      bullets: [
        'Clients must ensure accurate guest counts, timely creative approvals, and prompt access to venue spaces for setup and dismantling.',
        'Statutory permissions (such as PPL/IPRS music licenses, municipal/police sound permits, fire NOCs, or society approvals) will be coordinated by us only where explicitly included in the signed quotation; otherwise, venue/host permissions remain the client’s responsibility.',
        'Clients are responsible for any damage to rented production hardware, LED panels, furniture, or props caused by guests or unauthorized third parties at the venue.'
      ]
    },
    {
      heading: '5. Third-Party Vendors, Venues & Hospitality',
      body: [
        'For destination weddings, corporate offsites, hotel room blocks, travel tickets, and celebrity artist bookings, ARZU EVENT acts as coordinator with third-party venues, airlines, railways, hotels, and talent agencies. All check-in/check-out policies, hotel incidentals (laundry, mini-bar, extra meals, room upgrades), and carrier delays remain subject to the respective provider’s terms.'
      ]
    },
    {
      heading: '6. Force Majeure & Contingency ("Plan B")',
      body: [
        'Neither party shall be liable for delays or inability to perform caused by events beyond reasonable human control, including natural calamities, heavy storms/cyclones, landslides, road blockages, government curfews, strikes, political unrest, or public health lockdowns. In such cases, any additional costs for emergency weatherproofing, venue shifts, or extended stays will be borne at actuals, and rescheduling will be coordinated in good faith subject to vendor availability.'
      ]
    },
    {
      heading: '7. Confidentiality, Media Rights & Limitation of Liability',
      bullets: [
        'Strict client confidentiality is maintained for guest lists, VIP schedules, and corporate conference materials.',
        'ARZU EVENT reserves the right to photograph/film its decor and stage setups for portfolio use unless the client requests an explicit written Non-Disclosure Agreement (NDA) prior to the event.',
        `In all circumstances, the maximum aggregate liability of ${companyInfo.name} for any claim arising out of an event contract shall not exceed the total management fee actually paid by the client for that specific event.`
      ]
    },
    {
      heading: '8. Governing Law & Dispute Resolution',
      body: [
        'These Terms & Conditions are governed by the laws of India. Any dispute arising out of or in connection with our services, invoices, or digital platforms shall first be addressed amicably within 15 days, failing which the courts of Kolkata, West Bengal, India shall have exclusive jurisdiction.'
      ]
    }
  ];

  return (
    <LegalPageLayout
      title="Terms & Conditions"
      description={`Service agreement, GST & payment milestones, vendor responsibilities, and legal terms governing all events managed by ${companyInfo.name}.`}
      keywords="ARZU EVENT terms and conditions, event management contract India, Paytm merchant terms, corporate event terms Kolkata"
      canonicalPath="/terms-and-conditions"
    >
      {sections.map((sec, idx) => (
        <article
          key={idx}
          className="bg-white rounded-3xl p-6 sm:p-8 border border-champagne-300 shadow-sm space-y-3"
        >
          <h2 className="font-serif text-xl sm:text-2xl font-bold text-charcoal-950">
            {sec.heading}
          </h2>
          {sec.body &&
            sec.body.map((p, pIdx) => (
              <p key={pIdx} className="text-xs sm:text-sm text-charcoal-800 leading-relaxed">
                {p}
              </p>
            ))}
          {sec.bullets && (
            <ul className="space-y-2 pt-1">
              {sec.bullets.map((b, bIdx) => (
                <li key={bIdx} className="flex items-start gap-2.5 text-xs sm:text-sm text-charcoal-800 leading-relaxed">
                  <span className="w-1.5 h-1.5 rounded-full bg-gold-600 mt-2 shrink-0" />
                  <span>{b}</span>
                </li>
              ))}
            </ul>
          )}
        </article>
      ))}
    </LegalPageLayout>
  );
}
