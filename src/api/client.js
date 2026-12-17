// API Client connecting React to the PHP Backend with seamless fallback to mock data
import { GALLERY_ITEMS, TESTIMONIALS } from '../data/mockData';

const isViteDevServer = ['5173', '4173', '3000'].includes(window.location.port);
const API_BASE = isViteDevServer ? 'http://localhost:8000/api' : '/api';

export async function fetchProjects(category = 'all', type = 'all') {
  try {
    const url = new URL(`${API_BASE}/portfolio.php`, window.location.origin);
    if (category && category !== 'all') url.searchParams.set('category', category);
    if (type && type !== 'all') url.searchParams.set('type', type);

    const res = await fetch(url.toString(), { cache: 'no-store' });
    if (!res.ok) throw new Error('Network error');
    const json = await res.json();
    if (json.success && Array.isArray(json.data) && json.data.length > 0) {
      return json.data;
    }
  } catch (err) {
    console.warn('PHP API offline, using local fallback:', err);
  }

  // Fallback to local data
  return GALLERY_ITEMS.filter((item) => {
    const matchCat = category === 'all' || item.category === category;
    const matchType = type === 'all' || item.type === type;
    return matchCat && matchType;
  });
}

export async function fetchReviews() {
  try {
    const res = await fetch(`${API_BASE}/reviews.php`);
    if (!res.ok) throw new Error('Network error');
    const json = await res.json();
    if (json.success && Array.isArray(json.data) && json.data.length > 0) {
      return json.data;
    }
  } catch (err) {
    console.warn('PHP API offline for reviews, using fallback');
  }
  return TESTIMONIALS;
}

export async function fetchBrands() {
  try {
    const res = await fetch(`${API_BASE}/brands.php`);
    if (!res.ok) throw new Error('Network error');
    const json = await res.json();
    if (json.success && Array.isArray(json.data)) {
      return json.data;
    }
  } catch (err) {
    console.warn('PHP API offline for brands');
  }
  return [
    { id: 1, brand_name: 'ACC', category: 'Corporate Client', logo_url: '/uploads/brands/acc.png' },
    { id: 2, brand_name: 'JSW Cement', category: 'Corporate Client', logo_url: '/uploads/brands/jsw-cement.png' },
    { id: 3, brand_name: 'Birla Corporation Limited', category: 'Corporate Client', logo_url: '/uploads/brands/birla-corporation.png' },
    { id: 4, brand_name: 'Dalmia Cement', category: 'Corporate Client', logo_url: '/uploads/brands/dalmia-cement.png' },
    { id: 5, brand_name: 'Star Cement', category: 'Corporate Client', logo_url: '/uploads/brands/star-cement.png' },
    { id: 6, brand_name: 'OnePlus', category: 'Corporate Client', logo_url: '/uploads/brands/oneplus.png' },
    { id: 7, brand_name: 'OPPO', category: 'Corporate Client', logo_url: '/uploads/brands/oppo.png' },
    { id: 8, brand_name: 'vivo', category: 'Corporate Client', logo_url: '/uploads/brands/vivo.png' },
    { id: 9, brand_name: 'Samsung', category: 'Corporate Client', logo_url: '/uploads/brands/samsung.png' },
    { id: 10, brand_name: 'JSW Steel', category: 'Corporate Client', logo_url: '/uploads/brands/jsw-steel.png' },
    { id: 11, brand_name: 'Jindal Steel & Power', category: 'Corporate Client', logo_url: '/uploads/brands/jindal-steel-power.png' },
    { id: 12, brand_name: 'Tata Steel', category: 'Corporate Client', logo_url: '/uploads/brands/tata-steel.png' },
    { id: 13, brand_name: 'Elegant Steel', category: 'Corporate Client', logo_url: '/uploads/brands/elegant-steel.png' },
    { id: 14, brand_name: 'Captain Steel', category: 'Corporate Client', logo_url: '/uploads/brands/captain-steel.png' },
    { id: 15, brand_name: 'SRMB TMT', category: 'Corporate Client', logo_url: '/uploads/brands/srmb-tmt.png' }
  ];
}

export async function fetchSiteContent() {
  try {
    const res = await fetch(`${API_BASE}/site_content.php`, { cache: 'no-store' });
    if (!res.ok) throw new Error('Network error');
    const json = await res.json();
    if (json.success && json.data) {
      return json.data;
    }
  } catch (err) {
    console.warn('PHP API offline for site_content, using local defaults:', err);
  }
  return null;
}

export async function fetchInquiryChallenge() {
  try {
    const res = await fetch(`${API_BASE}/inquiries.php?challenge=1`);
    if (!res.ok) throw new Error('Network error');
    const json = await res.json();
    if (json && json.success && json.token && json.question) {
      return { question: json.question, token: json.token };
    }
  } catch (err) {
    console.warn('Unable to load inquiry security challenge:', err);
  }
  return null;
}

export async function submitInquiry(formData) {
  try {
    const res = await fetch(`${API_BASE}/inquiries.php`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(formData)
    });
    const json = await res.json().catch(() => null);
    if (!res.ok) {
      return {
        success: false,
        message: (json && json.message) || `Unable to submit inquiry (${res.status})`
      };
    }
    return json || { success: false, message: 'Unexpected server response' };
  } catch (err) {
    console.warn('Error submitting inquiry to PHP backend:', err);
    return { success: false, message: 'Unable to reach server. Please call or WhatsApp us directly.' };
  }
}
