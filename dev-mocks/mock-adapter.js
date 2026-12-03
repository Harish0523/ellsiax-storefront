/**
 * DEV-ONLY MOCK ADAPTER — NOT FOR PRODUCTION
 * Simulates PHP 8+ API responses in memory only (no localStorage/sessionStorage).
 * Disable by setting API_CONFIG.USE_DEV_MOCKS = false in /assets/js/config/api.js.
 */

const SAMPLE_CATEGORIES = [
  {
    id: 1,
    slug: 'fresh-vegetables',
    name: 'Fresh Vegetables',
    imageUrl: '/assets/img/fresh-produce-crate.jpg',
    imageAlt: 'Fresh seasonal vine tomatoes, green beans, and artichokes in a wooden crate',
    productCount: 1,
  },
  {
    id: 2,
    slug: 'fresh-fruits',
    name: 'Fresh Fruits',
    imageUrl: '/assets/img/fresh-produce-crate.jpg',
    imageAlt: 'Orchard citrus, figs, and seasonal produce sorted for dispatch',
    productCount: 1,
  },
  {
    id: 3,
    slug: 'rice-grains',
    name: 'Rice & Grains',
    imageUrl: '/assets/img/basmati-rice-grains.jpg',
    imageAlt: 'Aged Himalayan basmati rice, organic quinoa, and red lentils in glass jars',
    productCount: 2,
  },
  {
    id: 4,
    slug: 'spices-seasonings',
    name: 'Spices & Seasonings',
    imageUrl: '/assets/img/spices-saffron-jars.jpg',
    imageAlt: 'Ceylon cinnamon quills, green cardamom pods, turmeric, and saffron in stoneware bowls',
    productCount: 1,
  },
  {
    id: 5,
    slug: 'grocery-products',
    name: 'Grocery Products',
    imageUrl: '/assets/img/category-pantry.jpg',
    imageAlt: 'Assorted dry grocery staples stored in sealed apothecary jars',
    productCount: 1,
  },
  {
    id: 6,
    slug: 'frozen-foods',
    name: 'Frozen Foods',
    imageUrl: '/assets/img/import-export-logistics.jpg',
    imageAlt: 'Cold-chain temperature-controlled export provisions',
    productCount: 1,
  },
  {
    id: 7,
    slug: 'packaged-foods',
    name: 'Packaged Foods',
    imageUrl: '/assets/img/packaged-gourmet-foods.jpg',
    imageAlt: 'Artisan Italian bronze-die pasta and Mediterranean antipasti jars',
    productCount: 1,
  },
  {
    id: 8,
    slug: 'beverages',
    name: 'Beverages',
    imageUrl: '/assets/img/specialty-beverages-tea.jpg',
    imageAlt: 'Ceylon loose-leaf black tea tins, Swiss alpine botanical infusion, and cloudy apple juice',
    productCount: 1,
  },
  {
    id: 9,
    slug: 'imported-products',
    name: 'Imported Products',
    imageUrl: '/assets/img/product-sample.jpg',
    imageAlt: 'Cold-pressed Sicilian extra virgin olive oil bottle on travertine stone',
    productCount: 1,
  },
];

const SAMPLE_PRODUCTS = [
  {
    id: 101,
    slug: 'sicilian-extra-virgin-olive-oil-750ml',
    sku: 'ELX-OIL-01',
    name: 'Sicilian Cold-Pressed Extra Virgin Olive Oil',
    shortDescription: 'Single-estate cold-extracted olive oil harvested in western Sicily with peppery finish.',
    description: 'First cold-pressed extra virgin olive oil from Nocellara del Belice groves, bottled in UV-protected dark glass for Swiss households and specialty kitchens. Acidity < 0.25%. Store away from direct sunlight.',
    category: 'Imported Products',
    categorySlug: 'imported-products',
    priceChf: 18.5,
    unit: '750 ml',
    stockStatus: 'in_stock',
    stockQuantity: 48,
    isFeatured: true,
    isNewArrival: false,
    isPopular: true,
    createdAt: '2026-11-12',
    imageUrl: '/assets/img/product-sample.jpg',
    imageAlt: 'Amber glass bottle of Sicilian cold-pressed extra virgin olive oil',
    images: [
      { url: '/assets/img/product-sample.jpg', alt: 'Sicilian extra virgin olive oil 750 ml bottle' },
      { url: '/assets/img/packaged-gourmet-foods.jpg', alt: 'Mediterranean pantry pairing selection' },
    ],
  },
  {
    id: 102,
    slug: 'aged-himalayan-basmati-rice-5kg',
    sku: 'ELX-RIC-02',
    name: 'Aged Himalayan Extra-Long Basmati Rice',
    shortDescription: 'Two-year aged aromatic extra-long grain basmati selected for fluffy separation.',
    description: 'Single-origin Himalayan foothills basmati aged for 24 months prior to milling to lock in natural fragrance and clean grain elongation. Packed in breathable woven trade sacks for pantry longevity.',
    category: 'Rice & Grains',
    categorySlug: 'rice-grains',
    priceChf: 24.9,
    unit: '5 kg',
    stockStatus: 'in_stock',
    stockQuantity: 120,
    isFeatured: true,
    isNewArrival: true,
    isPopular: true,
    createdAt: '2026-11-22',
    imageUrl: '/assets/img/basmati-rice-grains.jpg',
    imageAlt: 'Aged basmati rice, organic quinoa, and red lentils in glass jars',
    images: [
      { url: '/assets/img/basmati-rice-grains.jpg', alt: 'Aged Himalayan basmati rice display' },
      { url: '/assets/img/category-pantry.jpg', alt: 'Dry pantry storage jars' },
    ],
  },
  {
    id: 103,
    slug: 'ceylon-cinnamon-cardamom-spice-trio',
    sku: 'ELX-SPC-03',
    name: 'Ceylon Alba Cinnamon & Green Cardamom Trio',
    shortDescription: 'Whole Ceylon cinnamon quills, green cardamom pods, and Tellicherry black pepper.',
    description: 'Hand-graded Alba grade Ceylon cinnamon sourced directly from Matara growers paired with aromatic whole green cardamom and sun-dried black peppercorns. Sealed in airtight retail pouches.',
    category: 'Spices & Seasonings',
    categorySlug: 'spices-seasonings',
    priceChf: 16.4,
    unit: '300 g',
    stockStatus: 'low_stock',
    stockQuantity: 6,
    isFeatured: true,
    isNewArrival: true,
    isPopular: true,
    createdAt: '2026-11-24',
    imageUrl: '/assets/img/spices-saffron-jars.jpg',
    imageAlt: 'Ceylon cinnamon quills, green cardamom pods, and whole peppercorns in stoneware bowls',
    images: [
      { url: '/assets/img/spices-saffron-jars.jpg', alt: 'Ceylon cinnamon and cardamom spice collection' },
    ],
  },
  {
    id: 104,
    slug: 'ticino-vine-tomato-artichoke-crate-4kg',
    sku: 'ELX-VEG-04',
    name: 'Vine-Ripened Tomato & Violet Artichoke Crate',
    shortDescription: 'Harvest-morning chilled vegetable crate packed for Swiss delivery within 24 hours.',
    description: 'Crisp vine tomatoes, violet artichokes, and fine green beans packed in breathable birch trade crates under temperature-controlled transport from partner growers.',
    category: 'Fresh Vegetables',
    categorySlug: 'fresh-vegetables',
    priceChf: 22.0,
    unit: '4 kg crate',
    stockStatus: 'in_stock',
    stockQuantity: 34,
    isFeatured: true,
    isNewArrival: true,
    isPopular: false,
    createdAt: '2026-11-25',
    imageUrl: '/assets/img/fresh-produce-crate.jpg',
    imageAlt: 'Fresh vine tomatoes, green beans, artichokes, and figs in a wooden crate',
    images: [
      { url: '/assets/img/fresh-produce-crate.jpg', alt: 'Fresh produce birch crate' },
    ],
  },
  {
    id: 105,
    slug: 'high-grown-ceylon-black-tea-250g',
    sku: 'ELX-BEV-05',
    name: 'High-Grown Ceylon Loose-Leaf Black Tea Tin',
    shortDescription: 'Single-estate Nuwara Eliya Pekoe loose tea packed in brushed steel aroma tins.',
    description: 'Bright copper-liquoring orthodox Ceylon black tea picked above 1,800 meters and vacuum-sealed within 48 hours of rolling for brisk, floral clarity.',
    category: 'Beverages',
    categorySlug: 'beverages',
    priceChf: 14.9,
    unit: '250 g tin',
    stockStatus: 'in_stock',
    stockQuantity: 65,
    isFeatured: false,
    isNewArrival: true,
    isPopular: true,
    createdAt: '2026-11-23',
    imageUrl: '/assets/img/specialty-beverages-tea.jpg',
    imageAlt: 'Brushed metal Ceylon black tea tin alongside botanical infusion and apple juice bottles',
    images: [
      { url: '/assets/img/specialty-beverages-tea.jpg', alt: 'Ceylon loose-leaf black tea tin and botanical beverages' },
    ],
  },
  {
    id: 106,
    slug: 'pugliese-bronze-die-pasta-antipasti-set',
    sku: 'ELX-PKG-06',
    name: 'Bronze-Die Pugliese Pasta & Sun-Dried Antipasti Set',
    shortDescription: 'Slow-dried durum wheat orecchiette, paccheri rigati, and sun-dried tomatoes in olive oil.',
    description: 'Traditional bronze-extruded durum semolina pasta paired with wood-fire roasted Mediterranean olives and sun-dried tomatoes jarred in extra virgin olive oil.',
    category: 'Packaged Foods',
    categorySlug: 'packaged-foods',
    priceChf: 19.8,
    unit: '1.5 kg bundle',
    stockStatus: 'in_stock',
    stockQuantity: 42,
    isFeatured: true,
    isNewArrival: false,
    isPopular: true,
    createdAt: '2026-11-18',
    imageUrl: '/assets/img/packaged-gourmet-foods.jpg',
    imageAlt: 'Bronze-die Italian pasta packs and glass antipasti jars on limestone',
    images: [
      { url: '/assets/img/packaged-gourmet-foods.jpg', alt: 'Artisan Pugliese pasta and antipasti jars' },
    ],
  },
  {
    id: 107,
    slug: 'organic-quinoa-red-lentils-duo-2kg',
    sku: 'ELX-GRC-07',
    name: 'Swiss Organic Tri-Color Quinoa & Red Lentils Duo',
    shortDescription: 'Pre-washed triple-color quinoa and split red lentils packed for daily pantry prep.',
    description: 'High-protein pantry staple bundle combining organic tri-color quinoa and quick-cooking red lentils inspected to Swiss Bio standards.',
    category: 'Grocery Products',
    categorySlug: 'grocery-products',
    priceChf: 13.5,
    unit: '2 x 1 kg',
    stockStatus: 'in_stock',
    stockQuantity: 85,
    isFeatured: false,
    isNewArrival: false,
    isPopular: true,
    createdAt: '2026-11-09',
    imageUrl: '/assets/img/category-pantry.jpg',
    imageAlt: 'Assorted dry grocery grains and legumes in glass storage jars',
    images: [
      { url: '/assets/img/category-pantry.jpg', alt: 'Pantry grains and legumes jars' },
    ],
  },
  {
    id: 108,
    slug: 'iqf-atlantic-cod-fillets-1kg',
    sku: 'ELX-FRZ-08',
    name: 'IQF Cold-Chain Atlantic Cod Fillets',
    shortDescription: 'Individually quick-frozen skinless Atlantic cod loins packed for cold-chain dispatch.',
    description: 'Line-caught North Atlantic cod loins Individually Quick Frozen at -35 C within four hours of landing. Currently awaiting inbound refrigerated vessel replenishment.',
    category: 'Frozen Foods',
    categorySlug: 'frozen-foods',
    priceChf: 26.5,
    unit: '1 kg pack',
    stockStatus: 'out_of_stock',
    stockQuantity: 0,
    isFeatured: false,
    isNewArrival: false,
    isPopular: false,
    createdAt: '2026-10-28',
    imageUrl: '/assets/img/import-export-logistics.jpg',
    imageAlt: 'Cold-chain export logistics warehouse',
    images: [
      { url: '/assets/img/import-export-logistics.jpg', alt: 'Cold-chain warehouse facility' },
    ],
  },
];

// In-memory runtime session state only (never localStorage)
const memoryCart = {
  items: [
    {
      itemId: 'ci-1',
      productId: 101,
      slug: 'sicilian-extra-virgin-olive-oil-750ml',
      name: 'Sicilian Cold-Pressed Extra Virgin Olive Oil',
      imageUrl: '/assets/img/product-sample.jpg',
      imageAlt: 'Sicilian cold-pressed extra virgin olive oil',
      unitPriceChf: 18.5,
      quantity: 2,
      stockStatus: 'in_stock',
    },
  ],
};

const memoryBusinessCart = {
  items: [
    {
      itemId: 'bci-1',
      productId: 101,
      slug: 'sicilian-extra-virgin-olive-oil-750ml',
      name: 'Sicilian Cold-Pressed Extra Virgin Olive Oil',
      imageUrl: '/assets/img/product-sample.jpg',
      imageAlt: 'Sicilian cold-pressed extra virgin olive oil',
      unitPriceChf: 14.9,
      quantity: 12,
      stockStatus: 'in_stock',
    },
  ],
};

const memoryOrders = [
  {
    orderId: 'ORD-2026-1042',
    orderRef: 'ELX-2026-1042',
    placedAt: '2026-11-20T09:15:00Z',
    status: 'Processing',
    itemCount: 24,
    totalChf: 357.6,
    timeline: [
      { step: 'submitted', label: 'Order Submitted', completedAt: '2026-11-20T09:15:00Z' },
      { step: 'confirmed', label: 'Account Pricing Verified', completedAt: '2026-11-20T10:30:00Z' },
      { step: 'packing', label: 'Warehouse Packing', completedAt: null },
      { step: 'dispatched', label: 'Dispatched', completedAt: null },
    ],
    items: [
      {
        sku: 'ELX-OIL-01',
        name: 'Sicilian Cold-Pressed Extra Virgin Olive Oil',
        quantity: 24,
        unitPriceChf: 14.9,
        lineTotalChf: 357.6,
      },
    ],
  },
  {
    orderId: 'ORD-2026-1019',
    orderRef: 'ELX-2026-1019',
    placedAt: '2026-11-04T14:20:00Z',
    status: 'Delivered',
    itemCount: 15,
    totalChf: 292.5,
    timeline: [
      { step: 'submitted', label: 'Order Submitted', completedAt: '2026-11-04T14:20:00Z' },
      { step: 'confirmed', label: 'Account Pricing Verified', completedAt: '2026-11-04T15:00:00Z' },
      { step: 'packing', label: 'Warehouse Packing', completedAt: '2026-11-05T08:40:00Z' },
      { step: 'dispatched', label: 'Delivered', completedAt: '2026-11-06T11:10:00Z' },
    ],
    items: [
      {
        sku: 'ELX-RIC-02',
        name: 'Aged Himalayan Extra-Long Basmati Rice',
        quantity: 15,
        unitPriceChf: 19.5,
        lineTotalChf: 292.5,
      },
    ],
  },
];

function computeCart(cartObj) {
  const items = cartObj.items.map((item) => ({
    ...item,
    lineTotalChf: Number((item.unitPriceChf * item.quantity).toFixed(2)),
  }));
  const itemCount = items.reduce((sum, item) => sum + item.quantity, 0);
  const subtotalChf = Number(items.reduce((sum, item) => sum + item.lineTotalChf, 0).toFixed(2));
  const shippingChf = items.length > 0 && subtotalChf < 150 ? 12.0 : 0;
  const totalChf = Number((subtotalChf + shippingChf).toFixed(2));
  return { items, itemCount, subtotalChf, shippingChf, totalChf };
}

export async function handleMockRequest(endpoint, options = {}) {
  const [pathOnly, queryStr] = endpoint.split('?');
  const params = new URLSearchParams(queryStr || '');
  const method = (options.method || 'GET').toUpperCase();

  if (pathOnly === '/csrf-token') {
    return { csrfToken: 'dev-mock-csrf-token' };
  }

  if (pathOnly === '/home') {
    return {
      banners: [
        {
          title: 'Seasonal Harvest & Pantry Arrivals',
          subtitle: 'Direct Swiss dispatch across all 26 cantons with complimentary delivery over CHF 150.00.',
          ctaLabel: 'Browse Catalogue',
          ctaHref: '/pages/products.html',
        },
        {
          title: 'Verified Trade & Wholesale Portal',
          subtitle: 'Apply for an approved B2B trade account to unlock case pricing and custom SKU contracts.',
          ctaLabel: 'Register Business',
          ctaHref: '/pages/business-register.html',
        },
      ],
      categories: SAMPLE_CATEGORIES,
      featured: SAMPLE_PRODUCTS.filter((p) => p.isFeatured),
      newArrivals: SAMPLE_PRODUCTS.filter((p) => p.isNewArrival),
      popular: SAMPLE_PRODUCTS.filter((p) => p.isPopular),
    };
  }

  if (pathOnly === '/categories') {
    return { items: SAMPLE_CATEGORIES };
  }

  if (pathOnly === '/products') {
    let list = [...SAMPLE_PRODUCTS];
    const search = (params.get('search') || '').trim().toLowerCase();
    const category = (params.get('category') || '').trim();
    const inStock = params.get('in_stock') === '1';
    const sort = params.get('sort') || 'newest';
    const page = Math.max(1, Number(params.get('page') || 1));
    const perPage = Math.max(1, Number(params.get('per_page') || 8));

    if (search) {
      list = list.filter(
        (p) =>
          p.name.toLowerCase().includes(search) ||
          p.shortDescription.toLowerCase().includes(search) ||
          p.sku.toLowerCase().includes(search)
      );
    }
    if (category) {
      list = list.filter((p) => p.categorySlug === category);
    }
    if (inStock) {
      list = list.filter((p) => p.stockStatus !== 'out_of_stock');
    }
    if (sort === 'price_asc') {
      list.sort((a, b) => a.priceChf - b.priceChf);
    } else if (sort === 'price_desc') {
      list.sort((a, b) => b.priceChf - a.priceChf);
    } else {
      list.sort((a, b) => b.createdAt.localeCompare(a.createdAt));
    }

    const totalItems = list.length;
    const totalPages = Math.max(1, Math.ceil(totalItems / perPage));
    const safePage = Math.min(page, totalPages);
    const start = (safePage - 1) * perPage;
    return {
      items: list.slice(start, start + perPage),
      pagination: { page: safePage, perPage, totalItems, totalPages },
    };
  }

  if (pathOnly.startsWith('/products/')) {
    const idOrSlug = decodeURIComponent(pathOnly.replace('/products/', ''));
    const product =
      SAMPLE_PRODUCTS.find((p) => p.slug === idOrSlug || String(p.id) === idOrSlug) || SAMPLE_PRODUCTS[0];
    const related = SAMPLE_PRODUCTS.filter((p) => p.id !== product.id).slice(0, 3);
    return { product, related };
  }

  // Public Cart
  if (pathOnly === '/cart' && method === 'GET') {
    return computeCart(memoryCart);
  }
  if (pathOnly === '/cart/items' && method === 'POST') {
    const { productId, quantity = 1 } = options.body || {};
    const prod = SAMPLE_PRODUCTS.find((p) => String(p.id) === String(productId));
    if (!prod || prod.stockStatus === 'out_of_stock') {
      return { __error: true, status: 422, message: 'Selected product is currently out of stock.' };
    }
    const existing = memoryCart.items.find((i) => String(i.productId) === String(prod.id));
    if (existing) {
      existing.quantity += Math.max(1, Number(quantity));
    } else {
      memoryCart.items.push({
        itemId: `ci-${Date.now()}`,
        productId: prod.id,
        slug: prod.slug,
        name: prod.name,
        imageUrl: prod.imageUrl,
        imageAlt: prod.imageAlt,
        unitPriceChf: prod.priceChf,
        quantity: Math.max(1, Number(quantity)),
        stockStatus: prod.stockStatus,
      });
    }
    return computeCart(memoryCart);
  }
  if (pathOnly.startsWith('/cart/items/') && method === 'PATCH') {
    const itemId = decodeURIComponent(pathOnly.replace('/cart/items/', ''));
    const target = memoryCart.items.find((i) => i.itemId === itemId);
    if (target) {
      target.quantity = Math.max(1, Number(options.body?.quantity || 1));
    }
    return computeCart(memoryCart);
  }
  if (pathOnly.startsWith('/cart/items/') && method === 'DELETE') {
    const itemId = decodeURIComponent(pathOnly.replace('/cart/items/', ''));
    memoryCart.items = memoryCart.items.filter((i) => i.itemId !== itemId);
    return computeCart(memoryCart);
  }

  if (pathOnly === '/checkout/guest' && method === 'POST') {
    const snapshot = computeCart(memoryCart);
    const ref = `ELX-GUEST-${Math.floor(1000 + Math.random() * 9000)}`;
    memoryCart.items = [];
    return {
      orderRef: ref,
      status: 'confirmed',
      paymentStatus: options.body?.paymentMethod === 'fail_demo' ? 'failed' : 'paid',
      totalChf: snapshot.totalChf,
    };
  }

  if (pathOnly.startsWith('/orders/confirmation/')) {
    const orderRef = decodeURIComponent(pathOnly.replace('/orders/confirmation/', ''));
    return {
      orderRef: orderRef || 'ELX-GUEST-1042',
      status: 'Confirmed',
      paymentStatus: 'Pending Confirmation',
      createdAt: new Date().toISOString(),
      items: [
        {
          name: 'Sicilian Cold-Pressed Extra Virgin Olive Oil',
          quantity: 2,
          unitPriceChf: 18.5,
          lineTotalChf: 37.0,
        },
      ],
      subtotalChf: 37.0,
      shippingChf: 12.0,
      totalChf: 49.0,
      customerSummary: {
        name: 'Elena Keller',
        country: 'Switzerland',
      },
    };
  }

  if (pathOnly === '/enquiries/business' && method === 'POST') {
    return {
      referenceId: `ENQ-${Math.floor(1000 + Math.random() * 9000)}`,
      message: 'Your business enquiry has been received. Our Zurich trade desk will respond within one business day.',
    };
  }

  if (pathOnly === '/contact' && method === 'POST') {
    return {
      referenceId: `CNT-${Math.floor(1000 + Math.random() * 9000)}`,
      message: 'Thank you for contacting Ellsiax Technologies (Pvt) Ltd.',
    };
  }

  if (pathOnly === '/business/auth/register' && method === 'POST') {
    return {
      status: 'Pending',
      message: 'Registration submitted. Your business account is pending administrator verification.',
    };
  }
  if (pathOnly === '/business/auth/login' && method === 'POST') {
    return {
      authenticated: true,
      accountStatus: 'Approved',
      businessName: 'Alpenmarkt Handel AG',
    };
  }
  if (pathOnly === '/business/auth/logout' && method === 'POST') {
    return { authenticated: false };
  }
  if (pathOnly === '/business/auth/forgot-password' && method === 'POST') {
    return { message: 'If an account matches this email, reset instructions have been sent.' };
  }
  if (pathOnly === '/business/auth/reset-password' && method === 'POST') {
    return { message: 'Your password has been updated. You may now log in.' };
  }

  // Business Dashboard
  if (pathOnly === '/business/overview') {
    const pageParams = new URLSearchParams(window.location.search);
    const demoStatus = (pageParams.get('demoStatus') || 'active').toLowerCase();
    const statusMap = {
      pending: {
        accountStatus: 'Pending',
        statusMessage: 'Your business registration is currently under review. Assigned wholesale pricing will unlock once verified.',
      },
      rejected: {
        accountStatus: 'Rejected',
        statusMessage: 'Your business application could not be approved. Please review your registration details or contact support.',
      },
      suspended: {
        accountStatus: 'Suspended',
        statusMessage: 'This business account is temporarily suspended. Ordering is paused until resolved with our trade desk.',
      },
      active: {
        accountStatus: 'Approved',
        statusMessage: '',
      },
    };
    const selected = statusMap[demoStatus] || statusMap.active;
    return {
      businessName: 'Alpenmarkt Handel AG',
      accountStatus: selected.accountStatus,
      statusMessage: selected.statusMessage,
      metrics: {
        activeOrders: 1,
        assignedSkus: 4,
        cartItems: computeCart(memoryBusinessCart).itemCount,
      },
      recentOrders: memoryOrders,
    };
  }

  if (pathOnly === '/business/profile' && method === 'GET') {
    return {
      businessName: 'Alpenmarkt Handel AG',
      registrationNumber: 'CHE-318.420.915',
      contactPerson: 'Marcello Bernasconi',
      email: 'procurement@alpenmarkt-handel.ch',
      phone: '+41 44 512 30 88',
      country: 'Switzerland',
      address: 'Industriestrasse 44',
      city: 'Zurich',
      postalCode: '8005',
      businessType: 'Retailer / Grocer',
      accountStatus: 'Approved',
    };
  }
  if (pathOnly === '/business/profile' && method === 'PUT') {
    return { message: 'Business profile updated.' };
  }

  if (pathOnly === '/business/catalogue') {
    return {
      items: SAMPLE_PRODUCTS.map((p) => ({
        ...p,
        priceChf: Number((p.priceChf * 0.8).toFixed(2)),
      })),
    };
  }

  if (pathOnly === '/business/assigned-prices') {
    return {
      items: SAMPLE_PRODUCTS.slice(0, 4).map((p, idx) => ({
        productId: p.id,
        sku: p.sku,
        name: p.name,
        unit: p.unit,
        assignedPriceChf: Number((p.priceChf * (0.76 + idx * 0.02)).toFixed(2)),
        minOrderQty: 6,
        stockStatus: p.stockStatus,
      })),
    };
  }

  if (pathOnly === '/business/wholesale-products') {
    return {
      items: SAMPLE_PRODUCTS.map((p) => ({
        productId: p.id,
        sku: p.sku,
        name: p.name,
        category: p.category,
        packSize: `Case of 12 (${p.unit})`,
        wholesalePriceChf: Number((p.priceChf * 12 * 0.78).toFixed(2)),
        minOrderCases: 2,
        stockStatus: p.stockStatus,
        imageUrl: p.imageUrl,
        imageAlt: p.imageAlt,
      })),
    };
  }

  if (pathOnly === '/business/cart' && method === 'GET') {
    return computeCart(memoryBusinessCart);
  }
  if (pathOnly === '/business/cart/items' && method === 'POST') {
    const { productId, quantity = 1 } = options.body || {};
    const prod = SAMPLE_PRODUCTS.find((p) => String(p.id) === String(productId));
    if (!prod || prod.stockStatus === 'out_of_stock') {
      return { __error: true, status: 422, message: 'Selected item is currently out of stock.' };
    }
    const existing = memoryBusinessCart.items.find((i) => String(i.productId) === String(prod.id));
    if (existing) {
      existing.quantity += Math.max(1, Number(quantity));
    } else {
      memoryBusinessCart.items.push({
        itemId: `bci-${Date.now()}`,
        productId: prod.id,
        slug: prod.slug,
        name: prod.name,
        imageUrl: prod.imageUrl,
        imageAlt: prod.imageAlt,
        unitPriceChf: Number((prod.priceChf * 0.8).toFixed(2)),
        quantity: Math.max(1, Number(quantity)),
        stockStatus: prod.stockStatus,
      });
    }
    return computeCart(memoryBusinessCart);
  }
  if (pathOnly.startsWith('/business/cart/items/') && method === 'PATCH') {
    const itemId = decodeURIComponent(pathOnly.replace('/business/cart/items/', ''));
    const target = memoryBusinessCart.items.find((i) => i.itemId === itemId);
    if (target) target.quantity = Math.max(1, Number(options.body?.quantity || 1));
    return computeCart(memoryBusinessCart);
  }
  if (pathOnly.startsWith('/business/cart/items/') && method === 'DELETE') {
    const itemId = decodeURIComponent(pathOnly.replace('/business/cart/items/', ''));
    memoryBusinessCart.items = memoryBusinessCart.items.filter((i) => i.itemId !== itemId);
    return computeCart(memoryBusinessCart);
  }

  if (pathOnly === '/business/checkout' && method === 'POST') {
    const ref = `ELX-B2B-${Math.floor(1000 + Math.random() * 9000)}`;
    memoryBusinessCart.items = [];
    return { orderRef: ref, status: 'Submitted' };
  }

  if (pathOnly === '/business/orders') {
    const status = (params.get('status') || '').toLowerCase();
    const search = (params.get('search') || '').toLowerCase();
    let list = [...memoryOrders];
    if (status) {
      list = list.filter((o) => o.status.toLowerCase() === status);
    }
    if (search) {
      list = list.filter((o) => o.orderRef.toLowerCase().includes(search));
    }
    return { items: list };
  }

  if (pathOnly.startsWith('/business/orders/')) {
    const id = decodeURIComponent(pathOnly.replace('/business/orders/', ''));
    return memoryOrders.find((o) => o.orderId === id || o.orderRef === id) || memoryOrders[0];
  }

  if (pathOnly === '/business/settings/password' && method === 'PUT') {
    return { message: 'Account password updated successfully.' };
  }
  if (pathOnly === '/business/settings/preferences' && method === 'PUT') {
    return { message: 'Notification preferences saved.' };
  }

  return undefined;
}
