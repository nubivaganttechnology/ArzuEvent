import React from 'react';
import LegalPageLayout from '../components/common/LegalPageLayout';
import { useSiteData } from '../context/SiteDataContext';

export default function PrivacyPolicyPage() {
  const { companyInfo } = useSiteData();

  const sections = [
    {
      heading: '1. Overview & Applicability',
      body: [
        `This Privacy Policy explains how ${companyInfo.name} ("we", "our", or "us") collects, uses, stores, and protects personal and business information when you visit our website (arzuevent.com), submit event consultation inquiries, make payments, or use the official ARZU EVENT Billing & Event Management application on Android (Google Play Store), Windows (Microsoft Store), macOS, or Web.`,
        'This policy complies with the Information Technology Act, 2000, the Information Technology (Reasonable Security Practices and Procedures and Sensitive Personal Data or Information) Rules, 2011, and the Digital Personal Data Protection Act, 2023 (India), as well as Google Play Store and Microsoft Store developer data safety requirements.'
      ]
    },
    {
      heading: '2. Information We Collect',
      bullets: [
        'Contact & Identity Information: Full name, phone/WhatsApp number, email address, residential or corporate office address, and GSTIN (for B2B corporate billing and tax invoices).',
        'Event & Consultation Details: Event type (Corporate, Wedding, or Social), tentative event dates, guest count, preferred venue/city, budget range, and custom planning notes.',
        'Billing & Transaction Records: Quotation numbers, proforma/tax invoice records, payment milestones, transaction reference IDs, and payment status processed via authorized gateways (such as Paytm Payment Gateway, UPI, NetBanking, or bank transfers). We do NOT store raw debit/credit card numbers, CVV, or UPI PINs on our servers.',
        'Uploaded Media & Documents (App & Admin Portal): Event photographs, corporate brand logos, digital signatures/stamps, and expense receipts uploaded voluntarily by authorized staff or clients via file/photo picker.',
        'Technical & Usage Analytics: Basic browser/device metadata, IP address, and analytics events (Google Analytics & Meta Pixel on the public website) used solely to improve website reliability and security.'
      ]
    },
    {
      heading: '3. App Permissions & Device Data (Play Store & Windows Store)',
      bullets: [
        'Storage / File & Media Picker: Used strictly when an authorized user chooses to upload a company logo, event photo, or export a PDF quotation/invoice/Excel report.',
        'Internet / Network Access: Used to synchronize quotations, invoices, client ledgers, and portfolio content securely with the ARZU EVENT server.',
        'Local Device Storage: The billing application stores operational data locally on your device for offline continuity and synchronizes securely over HTTPS with your configured server.',
        'No Background Tracking or Contacts Harvesting: Our application does NOT sell personal data, run third-party ad SDKs, or harvest phone contacts, SMS messages, or location in the background.'
      ]
    },
    {
      heading: '4. How We Use Your Information',
      bullets: [
        'To respond to wedding, corporate, and social event inquiries and prepare customized quotations.',
        'To generate GST-compliant invoices, process authorized payments through Paytm or bank channels, and maintain financial ledgers.',
        'To coordinate event venues, guest hospitality, airport transfers, and vendor schedules.',
        'To comply with applicable Indian tax (GST), accounting, and statutory legal obligations.'
      ]
    },
    {
      heading: '5. Data Sharing & Third-Party Processors',
      body: [
        'We never sell, rent, or trade your personal information to third-party marketing brokers. Information is shared strictly on a need-to-know basis with:'
      ],
      bullets: [
        'Authorized Payment Gateways (e.g., Paytm Payment Gateway / banking partners) solely to complete your payment transactions.',
        'Vetted Venue, Hospitality, or Production Partners only as required to execute your booked event.',
        'Government or Regulatory Authorities when legally mandated under Indian law.'
      ]
    },
    {
      heading: '6. Data Security, Retention & Deletion Rights',
      body: [
        'We implement role-based authentication, hashed passwords, API token verification, and HTTPS encryption to safeguard stored records. Financial and GST billing records are retained as mandated under Indian tax laws. Event inquiry and guest records are retained only for active client service or until deletion is requested.',
        `You may request access, correction, or deletion of your personal data at any time by emailing ${companyInfo.email} or calling ${companyInfo.phone}. Verified deletion requests are processed within 15 business days, subject to statutory GST/accounting retention requirements.`
      ]
    },
    {
      heading: '7. Children’s Privacy & Policy Updates',
      body: [
        'Our website, event booking services, and billing software are intended for adults (18 years and older) and business entities. We do not knowingly collect personal data from minors. We may update this Privacy Policy periodically, and any updates will be published on this page with a revised Effective Date.'
      ]
    }
  ];

  return (
    <LegalPageLayout
      title="Privacy Policy"
      description={`How ${companyInfo.name} collects, protects, and manages your personal and event data across our website, billing apps, and payment channels.`}
      keywords="ARZU EVENT privacy policy, event management privacy policy India, DPDP Act compliance, Play Store privacy policy"
      canonicalPath="/privacy-policy"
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
