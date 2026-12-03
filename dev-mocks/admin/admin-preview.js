(() => {
  'use strict';

  const PRICE_GROUPS = ['Retail', 'Wholesale', 'China Business', 'Hong Kong Business'];

  const ROLES = [
    { name: 'Super Admin', permissions: '["*"]' },
    { name: 'Operations Manager', permissions: '["orders.manage","stock.manage","business.manage","enquiries.manage","pricing.view"]' },
    { name: 'Catalog Editor', permissions: '["products.manage","categories.manage","pricing.manage","content.manage"]' },
  ];

  const state = {
    activeSection: 'dashboard',
    categories: [
      { id: 1, slug: 'fresh-vegetables', name: 'Fresh Vegetables', sortOrder: 1, isActive: true },
      { id: 2, slug: 'fresh-fruits', name: 'Fresh Fruits', sortOrder: 2, isActive: true },
      { id: 3, slug: 'rice-grains', name: 'Rice & Grains', sortOrder: 3, isActive: true },
      { id: 4, slug: 'spices-seasonings', name: 'Spices & Seasonings', sortOrder: 4, isActive: true },
      { id: 5, slug: 'grocery-products', name: 'Grocery Products', sortOrder: 5, isActive: true },
      { id: 6, slug: 'frozen-foods', name: 'Frozen Foods', sortOrder: 6, isActive: true },
      { id: 7, slug: 'packaged-foods', name: 'Packaged Foods', sortOrder: 7, isActive: true },
      { id: 8, slug: 'beverages', name: 'Beverages', sortOrder: 8, isActive: true },
      { id: 9, slug: 'imported-products', name: 'Imported Products', sortOrder: 9, isActive: true },
    ],
    products: [
      {
        id: 101,
        sku: 'ELX-OIL-01',
        name: 'Sicilian Cold-Pressed Extra Virgin Olive Oil',
        unit: '750 ml',
        categoryName: 'Imported Products',
        stockQty: 48,
        lowStockThreshold: 10,
        isActive: true,
        prices: { Retail: 18.5, Wholesale: 14.9, 'China Business': 14.2, 'Hong Kong Business': 13.8 },
      },
      {
        id: 102,
        sku: 'ELX-RIC-02',
        name: 'Aged Himalayan Extra-Long Basmati Rice',
        unit: '5 kg',
        categoryName: 'Rice & Grains',
        stockQty: 120,
        lowStockThreshold: 15,
        isActive: true,
        prices: { Retail: 24.9, Wholesale: 19.5, 'China Business': 18.4, 'Hong Kong Business': 17.9 },
      },
      {
        id: 103,
        sku: 'ELX-SPC-03',
        name: 'Ceylon Alba Cinnamon & Green Cardamom Trio',
        unit: '300 g',
        categoryName: 'Spices & Seasonings',
        stockQty: 6,
        lowStockThreshold: 10,
        isActive: true,
        prices: { Retail: 16.4, Wholesale: 12.8, 'China Business': 12.1, 'Hong Kong Business': 11.8 },
      },
      {
        id: 104,
        sku: 'ELX-VEG-04',
        name: 'Vine-Ripened Tomato & Violet Artichoke Crate',
        unit: '4 kg crate',
        categoryName: 'Fresh Vegetables',
        stockQty: 34,
        lowStockThreshold: 10,
        isActive: true,
        prices: { Retail: 22.0, Wholesale: 17.2, 'China Business': 16.5, 'Hong Kong Business': 16.0 },
      },
      {
        id: 105,
        sku: 'ELX-BEV-05',
        name: 'High-Grown Ceylon Loose-Leaf Black Tea Tin',
        unit: '250 g tin',
        categoryName: 'Beverages',
        stockQty: 65,
        lowStockThreshold: 12,
        isActive: true,
        prices: { Retail: 14.9, Wholesale: 11.4, 'China Business': 10.6, 'Hong Kong Business': 10.2 },
      },
      {
        id: 106,
        sku: 'ELX-PKG-06',
        name: 'Bronze-Die Pugliese Pasta & Antipasti Set',
        unit: '1.5 kg bundle',
        categoryName: 'Packaged Foods',
        stockQty: 42,
        lowStockThreshold: 10,
        isActive: true,
        prices: { Retail: 19.8, Wholesale: 15.6, 'China Business': 14.9, 'Hong Kong Business': 14.4 },
      },
      {
        id: 107,
        sku: 'ELX-GRC-07',
        name: 'Swiss Organic Tri-Color Quinoa & Red Lentils Duo',
        unit: '2 x 1 kg',
        categoryName: 'Grocery Products',
        stockQty: 85,
        lowStockThreshold: 15,
        isActive: true,
        prices: { Retail: 13.5, Wholesale: 10.4, 'China Business': 9.9, 'Hong Kong Business': 9.6 },
      },
      {
        id: 108,
        sku: 'ELX-FRZ-08',
        name: 'IQF Cold-Chain Atlantic Cod Fillets',
        unit: '1 kg pack',
        categoryName: 'Frozen Foods',
        stockQty: 0,
        lowStockThreshold: 10,
        isActive: true,
        prices: { Retail: 26.5, Wholesale: 21.0, 'China Business': 19.8, 'Hong Kong Business': 19.2 },
      },
    ],
    priceHistory: [
      { at: '2026-11-26 09:15:00', sku: 'ELX-OIL-01', group: 'Wholesale', oldVal: '15.20', newVal: '14.90', admin: 'Lukas Meier' },
      { at: '2026-11-25 14:40:00', sku: 'ELX-RIC-02', group: 'China Business', oldVal: '19.10', newVal: '18.40', admin: 'Lukas Meier' },
    ],
    stockMovements: [
      { at: '2026-11-26 08:30:00', sku: 'ELX-RIC-02', type: 'restock', delta: '+60', balance: 120, note: 'Basel Rhine container intake #BR-409' },
      { at: '2026-11-25 16:12:00', sku: 'ELX-OIL-01', type: 'order_deduction', delta: '-24', balance: 48, note: 'Order ELX-2026-1042' },
    ],
    orders: [
      { orderNumber: 'ELX-2026-1042', date: '2026-11-26 10:15', type: 'Business', tier: 'wholesale', customer: 'Alpenmarkt Handel AG', orderStatus: 'Processing', paymentStatus: 'Paid', totalChf: 357.6 },
      { orderNumber: 'ELX-2026-1041', date: '2026-11-25 17:42', type: 'Public', tier: 'retail', customer: 'Elena Keller (Zurich)', orderStatus: 'Confirmed', paymentStatus: 'Paid', totalChf: 61.9 },
      { orderNumber: 'ELX-2026-1039', date: '2026-11-24 11:05', type: 'Business', tier: 'hong_kong_business', customer: 'Harbour Fine Provisions Ltd', orderStatus: 'Dispatched', paymentStatus: 'Paid', totalChf: 1420.0 },
      { orderNumber: 'ELX-2026-1019', date: '2026-11-04 14:20', type: 'Business', tier: 'wholesale', customer: 'Alpenmarkt Handel AG', orderStatus: 'Delivered', paymentStatus: 'Paid', totalChf: 292.5 },
    ],
    customers: [
      { id: 1, businessName: 'Alpenmarkt Handel AG', regNo: 'CHE-318.420.915', contact: 'Marcello Bernasconi', email: 'procurement@alpenmarkt-handel.ch', country: 'Switzerland', group: 'Wholesale', docs: 1, status: 'Approved' },
      { id: 2, businessName: 'Harbour Fine Provisions Ltd', regNo: 'HK-BR-74920188', contact: 'Wing-Yan Leung', email: 'buying@harbourprovisions.hk', country: 'Hong Kong', group: 'Hong Kong Business', docs: 1, status: 'Approved' },
      { id: 3, businessName: 'Pacific Jade Gourmet Co., Ltd', regNo: 'CN-91310000MA1K', contact: 'Chen Wei', email: 'import@pacificjade.cn', country: 'China', group: 'China Business', docs: 1, status: 'Pending' },
    ],
    enquiries: [
      { id: 1, type: 'Wholesale', business: 'ZuriGastronomie GmbH', contact: 'Stefan Hofer', email: 's.hofer@zurigastro.ch', country: 'Switzerland', status: 'New', date: '2026-11-26 11:20', message: 'Requesting monthly pallet quote for Sicilian Olive Oil 750ml and Pugliese Pasta.' },
      { id: 2, type: 'Contact', business: '', contact: 'Nadia Rossi', email: 'n.rossi@ticinofoods.ch', country: 'Switzerland', status: 'In Progress', date: '2026-11-25 09:45', message: 'Checking next restock date for IQF Atlantic Cod Fillets (ELX-FRZ-08).' },
    ],
    banners: [
      { placement: 'promo', title: 'Seasonal Harvest & Pantry Arrivals', subtitle: 'Direct Swiss dispatch across all 26 cantons with complimentary delivery over CHF 150.00.', active: true },
      { placement: 'promo', title: 'Verified Trade & Wholesale Portal', subtitle: 'Apply for an approved B2B trade account to unlock case pricing and custom SKU contracts.', active: true },
    ],
    settings: {
      company_name: 'Ellsiax Technologies (Pvt) Ltd',
      delivery_flat_chf: '12.00',
      free_delivery_threshold_chf: '150.00',
      tax_rate_percent: '2.60',
      tax_mode: 'inclusive',
      about_content: 'Headquartered in Zurich, Ellsiax Technologies (Pvt) Ltd combines Swiss quality governance with direct grower and mill partnerships.',
      import_export_content: 'Operating through Zurich, Basel Rhine Port, and Geneva corridors for EU and international food trade.',
      contact_address: 'Hardturmstrasse 161, 8005 Zurich, Switzerland',
      contact_email: 'trade@ellsiax-provisions.ch',
      contact_phone: '+41 44 580 42 10',
      footer_summary: 'Swiss and international food and grocery sourcing, import/export, and CHF retail and wholesale supply.',
    },
    notice: null,
  };

  const SECTION_TITLES = {
    dashboard: 'Dashboard Overview',
    categories: 'Categories',
    products: 'Products & 4-Tier Pricing',
    pricing: 'Daily Pricing & History (CHF)',
    stock: 'Stock Management & Alerts',
    orders: 'Orders (Public & Business)',
    business: 'Business Customers & Approvals',
    enquiries: 'Contact & Wholesale Enquiries',
    content: 'Content & Banners',
    settings: 'Settings, Delivery, Tax & Admin Roles',
  };

  function el(tag, attrs = {}, children = []) {
    const node = document.createElement(tag);
    Object.entries(attrs).forEach(([k, v]) => {
      if (k === 'className') {
        node.className = v;
      } else if (k === 'text') {
        node.textContent = String(v);
      } else if (k.startsWith('on') && typeof v === 'function') {
        node.addEventListener(k.slice(2).toLowerCase(), v);
      } else if (v !== false && v !== null && v !== undefined) {
        node.setAttribute(k, String(v));
      }
    });
    const list = Array.isArray(children) ? children : [children];
    list.forEach((child) => {
      if (child === null || child === undefined) return;
      if (typeof child === 'string' || typeof child === 'number') {
        node.appendChild(document.createTextNode(String(child)));
      } else {
        node.appendChild(child);
      }
    });
    return node;
  }

  function statCard(label, value, colClass = 'col-6 col-md-3') {
    return el('div', { className: colClass }, [
      el('div', { className: 'ad-card p-3' }, [
        el('div', { className: 'ad-kpi-label mb-1', text: label }),
        el('div', { className: 'h4 ad-kpi-value mb-0', text: value }),
      ]),
    ]);
  }

  function statusClass(status) {
    const s = String(status).toLowerCase();
    if (['approved', 'active', 'delivered', 'paid', 'resolved'].includes(s)) return 'ad-status-text ad-status-ok';
    if (['pending', 'processing', 'confirmed', 'dispatched', 'new', 'in progress'].includes(s)) return 'ad-status-text ad-status-warn';
    return 'ad-status-text ad-status-danger';
  }

  function renderDashboard(root) {
    const lowStock = state.products.filter((p) => p.stockQty <= p.lowStockThreshold);
    const totalSales = state.orders.reduce((sum, o) => sum + o.totalChf, 0);
    const pendingOrders = state.orders.filter((o) => o.orderStatus !== 'Delivered').length;
    const completedOrders = state.orders.filter((o) => o.orderStatus === 'Delivered').length;

    root.appendChild(
      el('div', { className: 'row g-3 mb-4' }, [
        statCard('Products / Categories', `${state.products.length} / ${state.categories.length}`),
        statCard('Orders (Pending / Done)', `${state.orders.length} (${pendingOrders} / ${completedOrders})`),
        statCard('Public vs Business Orders', `${state.orders.filter((o) => o.type === 'Public').length} / ${state.orders.filter((o) => o.type === 'Business').length}`),
        statCard('Sales Summary (CHF)', `CHF ${totalSales.toFixed(2)}`),
        statCard('Business Customers', String(state.customers.length), 'col-6 col-md-4'),
        statCard('Pending Approvals', String(state.customers.filter((c) => c.status === 'Pending').length), 'col-6 col-md-4'),
        statCard('Low-Stock Alerts', String(lowStock.length), 'col-12 col-md-4'),
      ])
    );

    const recentOrdersCard = el('div', { className: 'ad-card p-3 p-lg-4' }, [
      el('div', { className: 'd-flex justify-content-between align-items-center mb-3' }, [
        el('h2', { className: 'h6 fw-semibold mb-0', text: 'Recent Orders' }),
        el('button', { type: 'button', className: 'btn btn-sm btn-outline-secondary', text: 'All Orders', onClick: () => navigate('orders') }),
      ]),
      el('div', { className: 'table-responsive' }, [
        el('table', { className: 'table table-sm mb-0 align-middle' }, [
          el('thead', {}, el('tr', {}, [
            el('th', { text: 'Order #' }),
            el('th', { text: 'Type' }),
            el('th', { text: 'Customer' }),
            el('th', { text: 'Status' }),
            el('th', { className: 'text-end', text: 'Total (CHF)' }),
          ])),
          el('tbody', {}, state.orders.map((ord) => el('tr', {}, [
            el('td', { className: 'ad-tabular fw-semibold', text: ord.orderNumber }),
            el('td', { className: 'small', text: ord.type }),
            el('td', { className: 'small', text: ord.customer }),
            el('td', {}, el('span', { className: statusClass(ord.orderStatus), text: `${ord.orderStatus} · ${ord.paymentStatus}` })),
            el('td', { className: 'text-end ad-tabular fw-semibold', text: ord.totalChf.toFixed(2) }),
          ]))),
        ]),
      ]),
    ]);

    const lowStockCard = el('div', { className: 'ad-card p-3 p-lg-4' }, [
      el('div', { className: 'd-flex justify-content-between align-items-center mb-3' }, [
        el('h2', { className: 'h6 fw-semibold mb-0', text: 'Low-Stock & Out-of-Stock Alerts' }),
        el('button', { type: 'button', className: 'btn btn-sm btn-outline-secondary', text: 'Manage Stock', onClick: () => navigate('stock') }),
      ]),
      el('div', { className: 'table-responsive' }, [
        el('table', { className: 'table table-sm mb-0 align-middle' }, [
          el('thead', {}, el('tr', {}, [
            el('th', { text: 'SKU' }),
            el('th', { text: 'Product' }),
            el('th', { className: 'text-end', text: 'Qty' }),
          ])),
          el('tbody', {}, lowStock.map((p) => el('tr', {}, [
            el('td', { className: 'ad-tabular small', text: p.sku }),
            el('td', { className: 'small', text: p.name }),
            el('td', { className: 'text-end ad-tabular fw-bold text-danger', text: p.stockQty }),
          ]))),
        ]),
      ]),
    ]);

    root.appendChild(el('div', { className: 'row g-4' }, [
      el('div', { className: 'col-12 col-xl-7' }, recentOrdersCard),
      el('div', { className: 'col-12 col-xl-5' }, lowStockCard),
    ]));
  }

  function renderCategories(root) {
    const nameInput = el('input', { type: 'text', className: 'form-control form-control-sm', required: true, placeholder: 'e.g. Organic Honey' });
    const sortInput = el('input', { type: 'number', className: 'form-control form-control-sm', value: String(state.categories.length + 1) });

    const form = el('form', {
      onSubmit: (e) => {
        e.preventDefault();
        const name = nameInput.value.trim();
        if (!name) return;
        const slug = name.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') || 'category';
        state.categories.push({ id: state.categories.length + 1, slug, name, sortOrder: parseInt(sortInput.value || '0', 10), isActive: true });
        state.notice = `Category "${name}" added.`;
        render();
      },
    }, [
      el('div', { className: 'mb-3' }, [el('label', { className: 'form-label small fw-medium', text: 'Category Name *' }), nameInput]),
      el('div', { className: 'mb-3' }, [el('label', { className: 'form-label small fw-medium', text: 'Sort Order' }), sortInput]),
      el('button', { type: 'submit', className: 'btn btn-ad-primary btn-sm w-100', text: 'Add Category' }),
    ]);

    root.appendChild(el('div', { className: 'row g-4' }, [
      el('div', { className: 'col-12 col-lg-4' }, el('div', { className: 'ad-card p-3 p-lg-4' }, [
        el('h2', { className: 'h6 fw-semibold mb-3', text: 'Add Category' }),
        form,
      ])),
      el('div', { className: 'col-12 col-lg-8' }, el('div', { className: 'ad-card p-3 p-lg-4' }, [
        el('h2', { className: 'h6 fw-semibold mb-3', text: `All Categories (${state.categories.length})` }),
        el('div', { className: 'table-responsive' }, el('table', { className: 'table table-sm align-middle mb-0' }, [
          el('thead', {}, el('tr', {}, [
            el('th', { text: 'Sort' }),
            el('th', { text: 'Category & Slug' }),
            el('th', { text: 'Status' }),
            el('th', { className: 'text-end', text: 'Actions' }),
          ])),
          el('tbody', {}, state.categories.map((c) => el('tr', {}, [
            el('td', { className: 'ad-tabular', text: c.sortOrder }),
            el('td', {}, [
              el('div', { className: 'fw-medium', text: c.name }),
              el('div', { className: 'small text-secondary ad-tabular', text: c.slug }),
            ]),
            el('td', {}, el('span', { className: c.isActive ? 'ad-status-text ad-status-ok' : 'ad-status-text text-secondary', text: c.isActive ? 'Active' : 'Inactive' })),
            el('td', { className: 'text-end' }, el('button', {
              type: 'button',
              className: 'btn btn-sm btn-outline-secondary',
              text: c.isActive ? 'Disable' : 'Enable',
              onClick: () => { c.isActive = !c.isActive; render(); },
            })),
          ]))),
        ])),
      ])),
    ]));
  }

  function renderProducts(root) {
    root.appendChild(el('div', { className: 'ad-card p-3 p-lg-4' }, [
      el('div', { className: 'd-flex justify-content-between align-items-center mb-3' }, [
        el('h2', { className: 'h6 fw-semibold mb-0', text: `Catalog Inventory & 4-Tier Prices (${state.products.length} SKUs)` }),
        el('button', { type: 'button', className: 'btn btn-ad-primary btn-sm', text: 'Bulk Edit Prices', onClick: () => navigate('pricing') }),
      ]),
      el('div', { className: 'table-responsive' }, el('table', { className: 'table table-sm align-middle mb-0' }, [
        el('thead', {}, el('tr', {}, [
          el('th', { text: 'SKU' }),
          el('th', { text: 'Product' }),
          el('th', { text: 'Category' }),
          el('th', { className: 'text-end', text: 'Retail (CHF)' }),
          el('th', { className: 'text-end', text: 'Wholesale' }),
          el('th', { className: 'text-end', text: 'Stock' }),
          el('th', { text: 'Status' }),
        ])),
        el('tbody', {}, state.products.map((p) => el('tr', {}, [
          el('td', { className: 'ad-tabular small', text: p.sku }),
          el('td', {}, [
            el('div', { className: 'fw-medium', text: p.name }),
            el('div', { className: 'small text-secondary', text: p.unit }),
          ]),
          el('td', { className: 'small', text: p.categoryName }),
          el('td', { className: 'text-end ad-tabular fw-semibold', text: p.prices.Retail.toFixed(2) }),
          el('td', { className: 'text-end ad-tabular text-secondary', text: p.prices.Wholesale.toFixed(2) }),
          el('td', { className: `text-end ad-tabular fw-semibold ${p.stockQty <= p.lowStockThreshold ? 'text-danger' : ''}`, text: p.stockQty }),
          el('td', {}, el('span', { className: p.stockQty === 0 ? 'ad-status-text ad-status-danger' : (p.stockQty <= p.lowStockThreshold ? 'ad-status-text ad-status-warn' : 'ad-status-text ad-status-ok'), text: p.stockQty === 0 ? 'Out of Stock' : (p.stockQty <= p.lowStockThreshold ? 'Low Stock' : 'In Stock') })),
        ]))),
      ])),
    ]));
  }

  function renderPricing(root) {
    root.appendChild(el('div', { className: 'ad-card p-3 p-lg-4 mb-4' }, [
      el('h2', { className: 'h6 fw-semibold mb-1', text: 'Daily Price Table (CHF, Min Qty 1)' }),
      el('p', { className: 'small text-secondary mb-3', text: 'Edit Retail, Wholesale, China Business, or Hong Kong Business prices directly. Negative numbers are blocked and edits append to the audit log.' }),
      el('div', { className: 'table-responsive' }, el('table', { className: 'table table-sm align-middle mb-0' }, [
        el('thead', {}, el('tr', {}, [
          el('th', { text: 'SKU' }),
          el('th', { text: 'Product' }),
          ...PRICE_GROUPS.map((g) => el('th', { text: `${g} (CHF)` })),
        ])),
        el('tbody', {}, state.products.map((p) => el('tr', {}, [
          el('td', { className: 'ad-tabular small', text: p.sku }),
          el('td', { className: 'small fw-medium', text: p.name }),
          ...PRICE_GROUPS.map((g) => el('td', {}, el('input', {
            type: 'number',
            step: '0.01',
            min: '0',
            className: 'form-control form-control-sm ad-tabular',
            value: p.prices[g].toFixed(2),
            onChange: (ev) => {
              const next = parseFloat(ev.target.value);
              if (Number.isNaN(next) || next < 0) {
                ev.target.value = p.prices[g].toFixed(2);
                return;
              }
              state.priceHistory.unshift({
                at: new Date().toISOString().slice(0, 19).replace('T', ' '),
                sku: p.sku,
                group: g,
                oldVal: p.prices[g].toFixed(2),
                newVal: next.toFixed(2),
                admin: 'Lukas Meier',
              });
              p.prices[g] = next;
              state.notice = `Updated ${p.sku} (${g}) to CHF ${next.toFixed(2)}.`;
              render();
            },
          }))),
        ]))),
      ])),
    ]));

    root.appendChild(el('div', { className: 'ad-card p-3 p-lg-4' }, [
      el('h2', { className: 'h6 fw-semibold mb-3', text: 'Price Change History' }),
      el('div', { className: 'table-responsive' }, el('table', { className: 'table table-sm small mb-0' }, [
        el('thead', {}, el('tr', {}, [
          el('th', { text: 'Date / Time' }),
          el('th', { text: 'SKU' }),
          el('th', { text: 'Price Group' }),
          el('th', { className: 'text-end', text: 'Old → New (CHF)' }),
          el('th', { text: 'Updated By' }),
        ])),
        el('tbody', {}, state.priceHistory.map((h) => el('tr', {}, [
          el('td', { className: 'ad-tabular', text: h.at }),
          el('td', { className: 'ad-tabular', text: h.sku }),
          el('td', { text: h.group }),
          el('td', { className: 'text-end ad-tabular fw-semibold', text: `${h.oldVal} → ${h.newVal}` }),
          el('td', { text: h.admin }),
        ]))),
      ])),
    ]));
  }

  function renderStock(root) {
    root.appendChild(el('div', { className: 'ad-card p-3 p-lg-4 mb-4' }, [
      el('h2', { className: 'h6 fw-semibold mb-3', text: 'Inventory & Stock Control' }),
      el('div', { className: 'table-responsive' }, el('table', { className: 'table table-sm align-middle mb-0' }, [
        el('thead', {}, el('tr', {}, [
          el('th', { text: 'SKU' }),
          el('th', { text: 'Product' }),
          el('th', { className: 'text-end', text: 'Current Qty' }),
          el('th', { className: 'text-end', text: 'Alert Level' }),
          el('th', { className: 'text-end', text: 'Quick Action' }),
        ])),
        el('tbody', {}, state.products.map((p) => el('tr', {}, [
          el('td', { className: 'ad-tabular small', text: p.sku }),
          el('td', { className: 'small fw-medium', text: p.name }),
          el('td', { className: `text-end ad-tabular fw-bold ${p.stockQty <= p.lowStockThreshold ? 'text-danger' : ''}`, text: p.stockQty }),
          el('td', { className: 'text-end ad-tabular text-secondary', text: p.lowStockThreshold }),
          el('td', { className: 'text-end' }, [
            el('button', {
              type: 'button',
              className: 'btn btn-sm btn-outline-primary me-1',
              text: '+20 Restock',
              onClick: () => {
                p.stockQty += 20;
                state.stockMovements.unshift({ at: new Date().toISOString().slice(0, 19).replace('T', ' '), sku: p.sku, type: 'restock', delta: '+20', balance: p.stockQty, note: 'Quick restock' });
                state.notice = `Restocked ${p.sku} (+20).`;
                render();
              },
            }),
            el('button', {
              type: 'button',
              className: 'btn btn-sm btn-outline-danger',
              disabled: p.stockQty === 0,
              text: 'Mark Out',
              onClick: () => {
                const diff = -p.stockQty;
                p.stockQty = 0;
                state.stockMovements.unshift({ at: new Date().toISOString().slice(0, 19).replace('T', ' '), sku: p.sku, type: 'out_of_stock_mark', delta: String(diff), balance: 0, note: 'Marked out of stock' });
                state.notice = `Marked ${p.sku} out of stock.`;
                render();
              },
            }),
          ]),
        ]))),
      ])),
    ]));

    root.appendChild(el('div', { className: 'ad-card p-3 p-lg-4' }, [
      el('h2', { className: 'h6 fw-semibold mb-3', text: 'Stock Movement Log' }),
      el('div', { className: 'table-responsive' }, el('table', { className: 'table table-sm small mb-0' }, [
        el('thead', {}, el('tr', {}, [
          el('th', { text: 'Date / Time' }),
          el('th', { text: 'SKU' }),
          el('th', { text: 'Type' }),
          el('th', { className: 'text-end', text: 'Delta' }),
          el('th', { className: 'text-end', text: 'Balance' }),
          el('th', { text: 'Note' }),
        ])),
        el('tbody', {}, state.stockMovements.map((m) => el('tr', {}, [
          el('td', { className: 'ad-tabular', text: m.at }),
          el('td', { className: 'ad-tabular', text: m.sku }),
          el('td', { text: m.type }),
          el('td', { className: 'text-end ad-tabular fw-semibold', text: m.delta }),
          el('td', { className: 'text-end ad-tabular', text: m.balance }),
          el('td', { text: m.note }),
        ]))),
      ])),
    ]));
  }

  function renderOrders(root) {
    root.appendChild(el('div', { className: 'ad-card p-3 p-lg-4' }, [
      el('h2', { className: 'h6 fw-semibold mb-3', text: `All Orders (${state.orders.length})` }),
      el('div', { className: 'table-responsive' }, el('table', { className: 'table table-sm align-middle mb-0' }, [
        el('thead', {}, el('tr', {}, [
          el('th', { text: 'Order #' }),
          el('th', { text: 'Placed' }),
          el('th', { text: 'Type / Tier' }),
          el('th', { text: 'Customer' }),
          el('th', { text: 'Order Status' }),
          el('th', { text: 'Payment' }),
          el('th', { className: 'text-end', text: 'Total (CHF)' }),
        ])),
        el('tbody', {}, state.orders.map((o) => el('tr', {}, [
          el('td', { className: 'ad-tabular fw-semibold', text: o.orderNumber }),
          el('td', { className: 'ad-tabular small', text: o.date }),
          el('td', { className: 'small', text: `${o.type} · ${o.tier}` }),
          el('td', { className: 'small fw-medium', text: o.customer }),
          el('td', {}, el('span', { className: statusClass(o.orderStatus), text: o.orderStatus })),
          el('td', {}, el('span', { className: statusClass(o.paymentStatus), text: o.paymentStatus })),
          el('td', { className: 'text-end ad-tabular fw-semibold', text: o.totalChf.toFixed(2) }),
        ]))),
      ])),
    ]));
  }

  function renderBusiness(root) {
    root.appendChild(el('div', { className: 'ad-card p-3 p-lg-4' }, [
      el('h2', { className: 'h6 fw-semibold mb-3', text: `Registered Business Accounts (${state.customers.length})` }),
      el('div', { className: 'table-responsive' }, el('table', { className: 'table table-sm align-middle mb-0' }, [
        el('thead', {}, el('tr', {}, [
          el('th', { text: 'Business & Reg #' }),
          el('th', { text: 'Contact' }),
          el('th', { text: 'Country' }),
          el('th', { text: 'Price Group' }),
          el('th', { text: 'Status' }),
          el('th', { className: 'text-end', text: 'Approval Action' }),
        ])),
        el('tbody', {}, state.customers.map((c) => el('tr', {}, [
          el('td', {}, [
            el('div', { className: 'fw-medium', text: c.businessName }),
            el('div', { className: 'small text-secondary ad-tabular', text: c.regNo }),
          ]),
          el('td', {}, [
            el('div', { className: 'small', text: c.contact }),
            el('div', { className: 'small text-secondary', text: c.email }),
          ]),
          el('td', { className: 'small', text: c.country }),
          el('td', { className: 'small fw-medium', text: c.group }),
          el('td', {}, el('span', { className: statusClass(c.status), text: c.status })),
          el('td', { className: 'text-end' }, [
            c.status !== 'Approved'
              ? el('button', {
                  type: 'button',
                  className: 'btn btn-sm btn-ad-primary me-1',
                  text: 'Approve',
                  onClick: () => { c.status = 'Approved'; state.notice = `${c.businessName} approved.`; render(); },
                })
              : el('button', {
                  type: 'button',
                  className: 'btn btn-sm btn-outline-danger',
                  text: 'Suspend',
                  onClick: () => { c.status = 'Suspended'; state.notice = `${c.businessName} suspended.`; render(); },
                }),
          ]),
        ]))),
      ])),
    ]));
  }

  function renderEnquiries(root) {
    root.appendChild(el('div', { className: 'ad-card p-3 p-lg-4' }, [
      el('h2', { className: 'h6 fw-semibold mb-3', text: `Submitted Enquiries (${state.enquiries.length})` }),
      el('div', { className: 'd-flex flex-column gap-3' }, state.enquiries.map((q) => el('div', { className: 'border rounded p-3 bg-light' }, [
        el('div', { className: 'd-flex justify-content-between align-items-start gap-2 mb-2' }, [
          el('div', {}, [
            el('div', { className: 'fw-semibold', text: `${q.type} · ${q.business || q.contact}` }),
            el('div', { className: 'small text-secondary', text: `${q.contact} · ${q.email} · ${q.date}` }),
          ]),
          el('span', { className: statusClass(q.status), text: q.status }),
        ]),
        el('div', { className: 'small bg-white border rounded p-2', text: q.message }),
      ]))),
    ]));
  }

  function renderContent(root) {
    const fields = [
      ['About Us Content', 'about_content'],
      ['Import & Export Content', 'import_export_content'],
      ['Zurich Office Address', 'contact_address'],
      ['Trade Desk Email', 'contact_email'],
      ['Telephone', 'contact_phone'],
      ['Footer Summary', 'footer_summary'],
    ];
    root.appendChild(el('div', { className: 'row g-4' }, [
      el('div', { className: 'col-12 col-lg-5' }, el('div', { className: 'ad-card p-3 p-lg-4' }, [
        el('h2', { className: 'h6 fw-semibold mb-3', text: `Active Homepage Banners (${state.banners.length})` }),
        el('div', { className: 'd-flex flex-column gap-2' }, state.banners.map((b) => el('div', { className: 'border rounded p-2 small' }, [
          el('div', { className: 'fw-semibold', text: b.title }),
          el('div', { className: 'text-secondary', text: b.subtitle }),
        ]))),
      ])),
      el('div', { className: 'col-12 col-lg-7' }, el('div', { className: 'ad-card p-3 p-lg-4' }, [
        el('h2', { className: 'h6 fw-semibold mb-3', text: 'Site Content & Zurich Contact Details' }),
        ...fields.map(([label, key]) => el('div', { className: 'mb-3' }, [
          el('label', { className: 'form-label small fw-medium', text: label }),
          el('input', { type: 'text', className: 'form-control form-control-sm', value: state.settings[key], readOnly: true }),
        ])),
      ])),
    ]));
  }

  function renderSettings(root) {
    root.appendChild(el('div', { className: 'row g-4' }, [
      el('div', { className: 'col-12 col-lg-5' }, el('div', { className: 'ad-card p-3 p-lg-4' }, [
        el('h2', { className: 'h6 fw-semibold mb-3', text: 'Swiss VAT, Delivery & Onboarding Settings' }),
        el('dl', { className: 'row small mb-0' }, [
          el('dt', { className: 'col-6 text-secondary', text: 'Company' }),
          el('dd', { className: 'col-6 fw-medium', text: state.settings.company_name }),
          el('dt', { className: 'col-6 text-secondary', text: 'Flat Delivery (CHF)' }),
          el('dd', { className: 'col-6 ad-tabular', text: state.settings.delivery_flat_chf }),
          el('dt', { className: 'col-6 text-secondary', text: 'Free Delivery Threshold' }),
          el('dd', { className: 'col-6 ad-tabular', text: `CHF ${state.settings.free_delivery_threshold_chf}` }),
          el('dt', { className: 'col-6 text-secondary', text: 'Swiss VAT Rate' }),
          el('dd', { className: 'col-6 ad-tabular', text: `${state.settings.tax_rate_percent}% (${state.settings.tax_mode})` }),
        ]),
      ])),
      el('div', { className: 'col-12 col-lg-7' }, el('div', { className: 'ad-card p-3 p-lg-4' }, [
        el('h2', { className: 'h6 fw-semibold mb-3', text: 'Admin Roles & RBAC Permissions' }),
        el('div', { className: 'table-responsive' }, el('table', { className: 'table table-sm small mb-0' }, [
          el('thead', {}, el('tr', {}, [el('th', { text: 'Role' }), el('th', { text: 'Permissions JSON' })])),
          el('tbody', {}, ROLES.map((r) => el('tr', {}, [
            el('td', { className: 'fw-medium', text: r.name }),
            el('td', { className: 'ad-tabular', text: r.permissions }),
          ]))),
        ])),
      ])),
    ]));
  }

  function navigate(section) {
    state.activeSection = section;
    state.notice = null;
    document.querySelectorAll('[data-section]').forEach((btn) => {
      btn.classList.toggle('active', btn.getAttribute('data-section') === section);
    });
    render();
  }

  function render() {
    const titleEl = document.getElementById('adminPageTitle');
    const root = document.getElementById('adminPreviewRoot');
    if (!root) return;
    if (titleEl) {
      titleEl.textContent = SECTION_TITLES[state.activeSection] || 'Admin Dashboard';
    }
    root.textContent = '';

    if (state.notice) {
      root.appendChild(el('div', { className: 'alert alert-success py-2 small', text: state.notice }));
    }

    switch (state.activeSection) {
      case 'dashboard': renderDashboard(root); break;
      case 'categories': renderCategories(root); break;
      case 'products': renderProducts(root); break;
      case 'pricing': renderPricing(root); break;
      case 'stock': renderStock(root); break;
      case 'orders': renderOrders(root); break;
      case 'business': renderBusiness(root); break;
      case 'enquiries': renderEnquiries(root); break;
      case 'content': renderContent(root); break;
      case 'settings': renderSettings(root); break;
      default: renderDashboard(root);
    }
  }

  document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-section]').forEach((btn) => {
      btn.addEventListener('click', () => {
        navigate(btn.getAttribute('data-section') || 'dashboard');
      });
    });
    render();
  });
})();
