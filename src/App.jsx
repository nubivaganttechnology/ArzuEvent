import React, { useEffect, useRef, useState } from 'react';
import { BrowserRouter as Router, Routes, Route, useLocation } from 'react-router-dom';
import Navbar from './components/Navbar';
import Footer from './components/Footer';
import WhatsAppButton from './components/WhatsAppButton';
import QuoteModal from './components/common/QuoteModal';
import { SiteDataProvider } from './context/SiteDataContext';

import HomePage from './pages/HomePage';
import AboutPage from './pages/AboutPage';
import ServicesPage from './pages/ServicesPage';
import GalleryPage from './pages/GalleryPage';
import ProcessFaqPage from './pages/ProcessFaqPage';
import ContactPage from './pages/ContactPage';
import UploadTool from './pages/UploadTool';
import PrivacyPolicyPage from './pages/PrivacyPolicyPage';
import TermsConditionsPage from './pages/TermsConditionsPage';
import RefundPolicyPage from './pages/RefundPolicyPage';
import NotFoundPage from './pages/NotFoundPage';

// Automatic scroll handler:
// 1. If navigating without hash -> always start at the exact top (0, 0)
// 2. If navigating with hash -> allow DOM to render and scroll directly to the anchor
function ScrollToTop() {
  const { pathname, hash } = useLocation();

  useEffect(() => {
    if (!hash) {
      window.scrollTo({ top: 0, left: 0, behavior: 'instant' });
    } else {
      const targetId = hash.replace('#', '');
      const timer = setTimeout(() => {
        const el = document.getElementById(targetId);
        if (el) {
          el.scrollIntoView({ behavior: 'smooth' });
        }
      }, 50);
      return () => clearTimeout(timer);
    }
  }, [pathname, hash]);

  return null;
}

// Track SPA client-side route transitions in Google Analytics (G-QKLP5KS3Q4) & Meta Pixel (1210112751463055)
function AnalyticsTracker() {
  const { pathname, search } = useLocation();
  const isFirstRender = useRef(true);

  useEffect(() => {
    if (isFirstRender.current) {
      isFirstRender.current = false;
      return;
    }

    const timer = setTimeout(() => {
      if (typeof window.gtag === 'function') {
        window.gtag('event', 'page_view', {
          page_path: `${pathname}${search}`,
          page_title: document.title,
          page_location: window.location.href,
        });
      }
      if (typeof window.fbq === 'function') {
        window.fbq('track', 'PageView');
      }
    }, 0);

    return () => clearTimeout(timer);
  }, [pathname, search]);

  return null;
}

export default function App() {
  const [quoteModalState, setQuoteModalState] = useState({ open: false, category: '' });

  const openQuoteModal = (category = '') => {
    setQuoteModalState({ open: true, category });
  };

  const closeQuoteModal = () => {
    setQuoteModalState({ open: false, category: '' });
  };

  return (
    <SiteDataProvider>
      <Router>
        <ScrollToTop />
        <AnalyticsTracker />
        <div className="min-h-screen bg-ivory-100 text-charcoal-900 flex flex-col justify-between selection:bg-gold-500 selection:text-white overflow-x-clip">
          <Navbar onOpenQuote={openQuoteModal} />
          
          <main className="flex-grow">
            <Routes>
              <Route path="/" element={<HomePage onOpenQuote={openQuoteModal} />} />
              <Route path="/about" element={<AboutPage onOpenQuote={openQuoteModal} />} />
              <Route path="/services" element={<ServicesPage onOpenQuote={openQuoteModal} />} />
              <Route path="/services/:serviceSlug" element={<ServicesPage onOpenQuote={openQuoteModal} />} />
              <Route path="/gallery" element={<GalleryPage onOpenQuote={openQuoteModal} />} />
              <Route path="/process-faq" element={<ProcessFaqPage onOpenQuote={openQuoteModal} />} />
              <Route path="/contact" element={<ContactPage />} />
              <Route path="/upload" element={<UploadTool />} />
              <Route path="/privacy-policy" element={<PrivacyPolicyPage />} />
              <Route path="/terms-and-conditions" element={<TermsConditionsPage />} />
              <Route path="/refund-cancellation-policy" element={<RefundPolicyPage />} />
              <Route path="*" element={<NotFoundPage />} />
            </Routes>
          </main>

          <Footer />
          <WhatsAppButton />
          <QuoteModal
            isOpen={quoteModalState.open}
            defaultCategory={quoteModalState.category}
            onClose={closeQuoteModal}
          />
        </div>
      </Router>
    </SiteDataProvider>
  );
}
