# Storefront Themes Documentation

## Available Themes

Vendors can select from multiple pre-built themes to customize their storefront appearance. Each theme offers a unique design and layout optimized for different product types and branding styles.

### 1. Modern Clean (default)
**Value:** `default`
**Best For:** General products, professional stores
**Features:**
- Clean, minimalist design
- Enhanced product cards with hover effects
- Quick view modal for fast product preview
- Add to cart buttons on product cards
- Wishlist functionality
- Mobile-responsive grid layout
- Dark mode support

### 2. Eco Fresh (eco_fresh)
**Value:** `eco_fresh`
**Best For:** Organic products, fresh produce, eco-friendly stores
**Features:**
- Fresh, vibrant design with green accent colors
- Featured categories with colorful circular cards
- Promotional banner sections (green and purple themes)
- Category filter tabs
- Prominent product images
- Quick action buttons (view, cart, wishlist)
- Perfect for grocery, organic food, and lifestyle stores

### 3. Classic Grid (classic_grid)
**Value:** `classic_grid`
**Best For:** Traditional e-commerce stores
**Features:**
- Traditional grid layout
- Uniform product cards
- Clean and simple design
- Easy to navigate

### 4. Featured Hero (featured_hero)
**Value:** `featured_hero`
**Best For:** Stores with featured/hero products
**Features:**
- Large hero banner section
- Highlight specific products
- Bold and dynamic layout

### 5. Masonry Magazine (masonry_magazine)
**Value:** `masonry_magazine`
**Best For:** Fashion, art, creative products
**Features:**
- Pinterest-style masonry layout
- Variable height cards
- Modern and artistic design
- Great for visual products

## How to Select a Theme

1. Navigate to **Vendor Dashboard → Storefront Settings**
2. Under the "Store Design" section, click on your preferred theme
3. Customize accent colors to match your brand
4. Upload your logo and banner
5. Click "Save Changes"
6. Click "Preview Storefront" to see your changes live

## Theme Customization Options

All themes support:
- **Custom Accent Color**: Choose from pre-defined palette or use custom hex color
- **Store Logo**: Upload your brand logo (max 2MB, jpeg/png/jpg/gif)
- **Banner Image**: Upload custom banner for your store (max 5MB)
- **Store Name & Description**: Customize your store information
- **Custom URL Slug**: Choose your store URL path

## Technical Details

### Theme Files Location
- **Component Path**: `resources/js/components/storefront/`
- **Theme Files**: 
  - `EcoFreshTheme.vue` - Eco Fresh theme
  - More themes can be added as needed

### Adding New Themes
1. Create a new Vue component in `resources/js/components/storefront/`
2. Import it in `resources/js/pages/public/storefront/Show.vue`
3. Add theme option in `app/Http/Controllers/Vendor/VendorStorefrontController.php`
4. Update validation rules to include new theme value
5. Document the theme in this file

## Color Palette
Pre-defined accent colors available:
- `#F68B1E` - Orange (default)
- `#2563EB` - Blue
- `#10B981` - Green
- `#8B5CF6` - Purple
- `#EF4444` - Red
- `#F59E0B` - Amber
- `#06B6D4` - Cyan
- `#EC4899` - Pink

## Support
For theme customization requests or issues, please contact support or submit a feature request.

---
Last Updated: January 2026

