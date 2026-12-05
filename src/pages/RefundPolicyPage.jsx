import React from 'react';
import LegalPageLayout from '../components/common/LegalPageLayout';
import { useSiteData } from '../context/SiteDataContext';

export default function RefundPolicyPage() {
  const { companyInfo } = useSiteData();

  const retentionSchedule = [
    {
      window: '90 Days or More Before Event Date',
      retention: '10% Retention (Planning & Admin Fee)',
      refund: 'Up to 90% Refundable (less non-refundable third-party venue/artist deposits)'
    },
    {
      window: '60 to 89 Days Before Event Date',
      retention: '25% Retention of Total Booking Value',
      refund: 'Balance paid above 25% refunded (subject to third-party vendor commitments)'
    },
    {
      window: '30 to 59 Days Before Event Date',
      retention: '50% Retention of Total Booking Value',
      refund: 'Balance paid above 50% refunded (subject to third-party vendor commitments)'
    },
    {
      window: 'Within 30 Days of Event Date (0–29 Days)',
      retention: '100% Retention / Non-Refundable',
      refund: 'No refund — full venue, decor fabrication, AV & crew inventory locked'
    }
  ];

  return (
    <LegalPageLayout
      title="Refund & Cancellation Policy"
      description={`Transparent cancellation retention schedule, rescheduling terms, and Paytm/bank refund timelines for ${companyInfo.name} bookings.`}
      keywords="ARZU EVENT refund policy, event cancellation policy India, Paytm refund policy, wedding planner cancellation rules"
      canonicalPath="/refund-cancellation-policy"
    >
      {/* 1. Standard Cancellation Retention Table */}
      <article className="bg-white rounded-3xl p-6 sm:p-8 border border-champagne-300 shadow-sm space-y-4">
        <h2 className="font-serif text-xl sm:text-2xl font-bold text-charcoal-950">
          1. Event Cancellation &amp; Retention Schedule
        </h2>
        <p className="text-xs sm:text-sm text-charcoal-800 leading-relaxed">
          Event production requires blocking venues, custom fabrication materials, audio-visual rigs, hospitality rooms, and creative teams well in advance. If a Client cancels a confirmed booking in writing, the following retention schedule applies based on the number of calendar days remaining prior to the scheduled Event / Check-In Date:
        </p>

        <div className="overflow-x-auto rounded-2xl border border-champagne-200">
          <table className="w-full text-left border-collapse text-xs sm:text-sm">
            <thead>
              <tr className="bg-charcoal-950 text-gold-300">
                <th className="p-3.5 font-bold uppercase tracking-wider text-[11px]">Cancellation Notice Window</th>
                <th className="p-3.5 font-bold uppercase tracking-wider text-[11px]">Retention / Fee</th>
                <th className="p-3.5 font-bold uppercase tracking-wider text-[11px]">Refund Eligibility</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-champagne-200 bg-ivory-50/50">
              {retentionSchedule.map((row, idx) => (
                <tr key={idx} className="hover:bg-ivory-100/70 transition-colors">
                  <td className="p-3.5 font-bold text-charcoal-950">{row.window}</td>
                  <td className="p-3.5 font-semibold text-gold-800">{row.retention}</td>
                  <td className="p-3.5 text-charcoal-700">{row.refund}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </article>

      {/* 2. Third-Party Non-Refundable Commitments */}
      <article className="bg-white rounded-3xl p-6 sm:p-8 border border-champagne-300 shadow-sm space-y-3">
        <h2 className="font-serif text-xl sm:text-2xl font-bold text-charcoal-950">
          2. Third-Party Venue, Travel &amp; Artist Deposits
        </h2>
        <ul className="space-y-2">
          <li className="flex items-start gap-2.5 text-xs sm:text-sm text-charcoal-800 leading-relaxed">
            <span className="w-1.5 h-1.5 rounded-full bg-gold-600 mt-2 shrink-0" />
            <span>
              Advances already remitted on the Client’s behalf to hotels, resorts, airlines, railways, celebrity performers, or custom fabrication vendors are governed by the respective third party’s actual cancellation terms.
            </span>
          </li>
          <li className="flex items-start gap-2.5 text-xs sm:text-sm text-charcoal-800 leading-relaxed">
            <span className="w-1.5 h-1.5 rounded-full bg-gold-600 mt-2 shrink-0" />
            <span>
              Custom-built sets, personalized print collaterals, e-invites, and perishable floral orders already procured are non-refundable once production has commenced.
            </span>
          </li>
        </ul>
      </article>

      {/* 3. Postponement & Rescheduling */}
      <article className="bg-white rounded-3xl p-6 sm:p-8 border border-champagne-300 shadow-sm space-y-3">
        <h2 className="font-serif text-xl sm:text-2xl font-bold text-charcoal-950">
          3. Date Postponement &amp; Rescheduling
        </h2>
        <p className="text-xs sm:text-sm text-charcoal-800 leading-relaxed">
          If you need to postpone your event instead of cancelling, we offer a one-time date transfer (valid within 6 months of the original event date) at no additional management penalty, provided written notice is received at least <strong>45 days prior</strong> to the event and subject to venue/vendor availability and any seasonal price difference.
        </p>
      </article>

      {/* 4. Payment Gateway & Refund Processing Timeline */}
      <article className="bg-white rounded-3xl p-6 sm:p-8 border border-champagne-300 shadow-sm space-y-3">
        <h2 className="font-serif text-xl sm:text-2xl font-bold text-charcoal-950">
          4. Refund Processing Method &amp; Timeline (Paytm / Bank / RBI Norms)
        </h2>
        <ul className="space-y-2">
          <li className="flex items-start gap-2.5 text-xs sm:text-sm text-charcoal-800 leading-relaxed">
            <span className="w-1.5 h-1.5 rounded-full bg-gold-600 mt-2 shrink-0" />
            <span>
              <strong>Original Payment Mode:</strong> All approved refunds for payments made via Paytm Payment Gateway (UPI, Credit/Debit Cards, NetBanking, Paytm Wallet) or bank transfer (NEFT/RTGS/IMPS) will be credited back strictly to the <strong>original source account/payment method</strong>—no cash refunds are issued.
            </span>
          </li>
          <li className="flex items-start gap-2.5 text-xs sm:text-sm text-charcoal-800 leading-relaxed">
            <span className="w-1.5 h-1.5 rounded-full bg-gold-600 mt-2 shrink-0" />
            <span>
              <strong>Processing Timeframe:</strong> Eligible refunds are initiated within <strong>7 to 14 business days</strong> from receipt of formal written cancellation approval and vendor reconciliation. Bank/card issuer settlement timelines may take an additional 3–5 working days depending on your bank.
            </span>
          </li>
          <li className="flex items-start gap-2.5 text-xs sm:text-sm text-charcoal-800 leading-relaxed">
            <span className="w-1.5 h-1.5 rounded-full bg-gold-600 mt-2 shrink-0" />
            <span>
              <strong>Duplicate / Failed Transactions:</strong> If an online payment is debited twice or fails to reflect against your invoice due to a gateway error, the excess amount is automatically reconciled and refunded in full within 5–7 business days.
            </span>
          </li>
        </ul>
      </article>

      {/* 5. How to Request a Cancellation */}
      <article className="bg-white rounded-3xl p-6 sm:p-8 border border-champagne-300 shadow-sm space-y-2">
        <h2 className="font-serif text-xl sm:text-2xl font-bold text-charcoal-950">
          5. How to Submit a Cancellation or Refund Request
        </h2>
        <p className="text-xs sm:text-sm text-charcoal-800 leading-relaxed">
          All cancellation or rescheduling requests must be sent in writing from your registered email address to{' '}
          <a href={`mailto:${companyInfo.email}`} className="text-gold-700 font-bold underline">
            {companyInfo.email}
          </a>{' '}
          mentioning your <strong>Invoice / Quotation Number</strong>, <strong>Event Date</strong>, and payment transaction reference. Verbal cancellations are not considered valid until confirmed in writing.
        </p>
      </article>
    </LegalPageLayout>
  );
}
