import { jsxs, jsx, Fragment } from "react/jsx-runtime";
import { useState, useEffect, useMemo } from "react";
import { b as useUIStore, c as useCartStore, f as formatPrice, t as trackAddToCart, d as useCartDrawerStore } from "../ssr.js";
import { usePage, Link, router } from "@inertiajs/react";
import { X, Ruler, AlertCircle } from "lucide-react";
import "zustand";
import "zustand/middleware";
import "axios";
import "clsx";
import "tailwind-merge";
import "react-confetti";
import "react-use";
import "swiper/react";
import "swiper/modules";
import "html5-qrcode";
import "@inertiajs/react/server";
import "react-dom/server";
function QuickViewModal() {
  const { settings } = usePage().props;
  const { quickViewProduct: product, quickViewAction: action, closeQuickView } = useUIStore();
  const cart = useCartStore();
  const [selectedColor, setSelectedColor] = useState(null);
  const [selectedSize, setSelectedSize] = useState(null);
  const [selectionError, setSelectionError] = useState(null);
  useEffect(() => {
    if (product) {
      setSelectedColor(null);
      setSelectedSize(null);
      setSelectionError(null);
    }
  }, [product]);
  const colors = useMemo(() => {
    var _a;
    if (!product) return [];
    const all = /* @__PURE__ */ new Map();
    (_a = product.variants) == null ? void 0 : _a.forEach((v) => {
      const c = v.attributes.find((a) => a.name === "Color");
      if (c && !all.has(c.value)) all.set(c.value, c);
    });
    return Array.from(all.values());
  }, [product]);
  const sizes = useMemo(() => {
    var _a;
    if (!product) return [];
    const all = /* @__PURE__ */ new Set();
    (_a = product.variants) == null ? void 0 : _a.forEach((v) => {
      const s = v.attributes.find((a) => a.name === "Size");
      if (s) all.add(s.value);
    });
    return Array.from(all);
  }, [product]);
  const currentVariant = useMemo(() => {
    if (!product) return null;
    if (colors.length > 0 && !selectedColor) return null;
    if (sizes.length > 0 && !selectedSize) return null;
    return product.variants.find((v) => {
      var _a, _b;
      const matchColor = colors.length === 0 || ((_a = v.attributes.find((a) => a.name === "Color")) == null ? void 0 : _a.value) === selectedColor;
      const matchSize = sizes.length === 0 || ((_b = v.attributes.find((a) => a.name === "Size")) == null ? void 0 : _b.value) === selectedSize;
      return matchColor && matchSize;
    });
  }, [product, selectedColor, selectedSize, colors, sizes]);
  const displayImage = useMemo(() => {
    var _a, _b, _c, _d;
    if (!product) return "";
    if (selectedColor) {
      const colorObj = colors.find((c) => c.value === selectedColor);
      if (colorObj) {
        const img = (_a = product.images) == null ? void 0 : _a.find((i) => {
          var _a2, _b2;
          return ((_a2 = i.color_id) == null ? void 0 : _a2.toString()) === ((_b2 = colorObj.id) == null ? void 0 : _b2.toString());
        });
        if (img) return img.url;
      }
    }
    const primary = (_b = product.images) == null ? void 0 : _b.find((i) => i.is_primary);
    return (primary == null ? void 0 : primary.url) || ((_d = (_c = product.images) == null ? void 0 : _c[0]) == null ? void 0 : _d.url) || product.image || "";
  }, [product, selectedColor, colors]);
  if (!product) return null;
  const isPDP = typeof window !== "undefined" && window.location.pathname.startsWith("/product/");
  const activeCouponPrice = currentVariant ? currentVariant.coupon_price : product.coupon_price;
  const buyNowPrice = activeCouponPrice != null ? activeCouponPrice : currentVariant ? currentVariant.price : product.price;
  const handleAction = () => {
    var _a, _b, _c, _d;
    const missingColor = colors.length > 0 && !selectedColor;
    const missingSize = sizes.length > 0 && !selectedSize;
    if (missingColor && missingSize) {
      setSelectionError("Please select a color and size before continuing.");
      return;
    }
    if (missingColor) {
      setSelectionError("Please select a color before continuing.");
      return;
    }
    if (missingSize) {
      setSelectionError("Please select a size before continuing.");
      return;
    }
    if (!currentVariant) {
      setSelectionError("Selected option is currently unavailable.");
      return;
    }
    if (currentVariant.stock <= 0) {
      setSelectionError("This variant is currently out of stock.");
      return;
    }
    setSelectionError(null);
    const colorObj = colors.find((c) => c.value === selectedColor);
    let variantLabel = "";
    if (selectedColor && selectedSize) variantLabel = `${selectedColor} - ${selectedSize}`;
    else if (selectedColor) variantLabel = selectedColor;
    else if (selectedSize) variantLabel = selectedSize;
    const colorImg = colorObj ? (_a = product.images) == null ? void 0 : _a.find((img) => {
      var _a2, _b2;
      return ((_a2 = img.color_id) == null ? void 0 : _a2.toString()) === ((_b2 = colorObj.id) == null ? void 0 : _b2.toString());
    }) : null;
    cart.addItem({
      skuId: currentVariant.id,
      skuCode: currentVariant.code || void 0,
      productId: product.id,
      name: product.name,
      slug: product.slug,
      variant: variantLabel,
      price: currentVariant.price,
      mrp: currentVariant.mrp,
      image: (colorImg == null ? void 0 : colorImg.url) || product.image || ((_c = (_b = product.images) == null ? void 0 : _b[0]) == null ? void 0 : _c.url) || "",
      quantity: 1,
      colorName: selectedColor || void 0,
      colorHex: (colorObj == null ? void 0 : colorObj.meta) || void 0,
      sizeName: selectedSize || void 0,
      size: selectedSize || void 0,
      deliveryDate: ((_d = product.delivery_timeline) == null ? void 0 : _d.formatted_date) || void 0,
      exchangeDays: product.is_exchangeable ? product.exchange_days : null,
      returnDays: product.is_returnable ? product.return_days : null
    });
    trackAddToCart(product, 1, currentVariant.code);
    closeQuickView();
    if (action === "buy") {
      router.visit("/checkout");
    } else if ((settings == null ? void 0 : settings.cart_drawer_enabled) !== "0") {
      useCartDrawerStore.getState().openCartDrawer();
    }
  };
  return /* @__PURE__ */ jsxs("div", { className: "fixed inset-0 z-50 flex items-center justify-center p-4 md:p-8", children: [
    /* @__PURE__ */ jsx("div", { className: "absolute inset-0 bg-black/60 backdrop-blur-sm", onClick: closeQuickView }),
    /* @__PURE__ */ jsxs("div", { className: "relative bg-white w-full max-w-3xl rounded-2xl shadow-2xl overflow-hidden flex flex-col max-h-[90vh]", children: [
      /* @__PURE__ */ jsxs("div", { className: "p-4 border-b flex justify-between items-center bg-gray-50 shrink-0", children: [
        /* @__PURE__ */ jsx("h2", { className: "font-bold text-lg truncate pr-4", children: product.name }),
        /* @__PURE__ */ jsx("button", { onClick: closeQuickView, className: "p-1.5 hover:bg-gray-200 rounded-full transition-colors", children: /* @__PURE__ */ jsx(X, { size: 18 }) })
      ] }),
      /* @__PURE__ */ jsxs("div", { className: "p-6 overflow-y-auto flex-1 space-y-6 flex flex-col md:flex-row gap-6", children: [
        /* @__PURE__ */ jsx("div", { className: `${isPDP ? "w-[40%] md:w-[30%]" : "w-[50%] md:w-2/5"} mx-auto shrink-0`, children: /* @__PURE__ */ jsx("div", { className: "aspect-[3/4] bg-gray-100 rounded-xl overflow-hidden relative border border-gray-200", children: displayImage ? /* @__PURE__ */ jsx("img", { src: displayImage, alt: product.name, className: "absolute inset-0 w-full h-full object-cover" }) : /* @__PURE__ */ jsx("div", { className: "absolute inset-0 flex items-center justify-center text-gray-400", children: "No Image" }) }) }),
        /* @__PURE__ */ jsxs("div", { className: "flex-1 space-y-6", children: [
          colors.length > 0 && /* @__PURE__ */ jsxs("div", { children: [
            /* @__PURE__ */ jsxs("p", { className: `text-xs font-bold uppercase tracking-widest mb-3 ${selectionError && !selectedColor ? "text-red-600" : "text-gray-400"}`, children: [
              "Color",
              selectionError && !selectedColor ? " *" : ""
            ] }),
            /* @__PURE__ */ jsx("div", { className: "flex flex-wrap gap-2", children: colors.map((c) => /* @__PURE__ */ jsx(
              "button",
              {
                onClick: () => {
                  setSelectedColor(c.value);
                  setSelectionError(null);
                },
                className: `w-10 h-10 rounded-full border-2 transition-all ${selectedColor === c.value ? "border-black ring-2 ring-black/20 scale-110" : selectionError && !selectedColor ? "border-red-300 hover:border-red-500" : "border-gray-200 hover:border-gray-400"}`,
                style: { backgroundColor: c.meta || "#ccc" },
                title: c.value
              },
              c.value
            )) })
          ] }),
          sizes.length > 0 && /* @__PURE__ */ jsxs("div", { children: [
            /* @__PURE__ */ jsxs("div", { className: "flex items-center justify-between mb-3", children: [
              /* @__PURE__ */ jsxs("p", { className: `text-xs font-bold uppercase tracking-widest ${selectionError && !selectedSize ? "text-red-600" : "text-gray-400"}`, children: [
                "Size",
                selectionError && !selectedSize ? " *" : ""
              ] }),
              product.size_chart && /* @__PURE__ */ jsxs(Link, { href: `/product/${product.slug}`, onClick: closeQuickView, className: "text-[10px] font-bold text-gray-500 underline uppercase tracking-wider hover:text-black transition-colors underline-offset-4 flex items-center gap-1", children: [
                /* @__PURE__ */ jsx(Ruler, { size: 12 }),
                " View Size Chart"
              ] })
            ] }),
            /* @__PURE__ */ jsx("div", { className: "flex flex-wrap gap-2", children: sizes.map((s) => {
              const inStock = product.variants.some(
                (v) => {
                  var _a, _b;
                  return (!selectedColor || ((_a = v.attributes.find((a) => a.name === "Color")) == null ? void 0 : _a.value) === selectedColor) && ((_b = v.attributes.find((a) => a.name === "Size")) == null ? void 0 : _b.value) === s && v.stock > 0;
                }
              );
              return /* @__PURE__ */ jsx(
                "button",
                {
                  onClick: () => {
                    if (inStock) {
                      setSelectedSize(s);
                      setSelectionError(null);
                    }
                  },
                  disabled: !inStock,
                  className: `min-w-[3rem] h-10 px-3 rounded-xl border font-bold text-sm transition-all
                                                ${selectedSize === s ? "border-black bg-black text-white" : !inStock ? "opacity-30 border-gray-200 cursor-not-allowed bg-gray-50" : selectionError && !selectedSize ? "border-red-300 hover:border-black text-gray-700 bg-white" : "border-gray-200 hover:border-black text-gray-700 bg-white"}`,
                  children: s
                },
                s
              );
            }) })
          ] })
        ] })
      ] }),
      selectionError && /* @__PURE__ */ jsxs(
        "div",
        {
          role: "alert",
          "aria-live": "polite",
          className: "px-4 py-2.5 bg-red-50 border-t border-red-200 text-red-700 text-xs font-semibold flex items-center gap-2 shrink-0",
          children: [
            /* @__PURE__ */ jsx(AlertCircle, { size: 15, className: "shrink-0 text-red-600" }),
            /* @__PURE__ */ jsx("span", { children: selectionError })
          ]
        }
      ),
      /* @__PURE__ */ jsxs("div", { className: "p-4 border-t bg-gray-50 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4 shrink-0", children: [
        /* @__PURE__ */ jsxs("div", { className: "flex flex-col min-w-0", children: [
          /* @__PURE__ */ jsxs("div", { className: "flex items-baseline gap-2", children: [
            /* @__PURE__ */ jsx("span", { className: "text-xl font-black text-gray-900 leading-none", children: formatPrice(currentVariant ? currentVariant.price : product.price) }),
            (currentVariant ? currentVariant.mrp : product.mrp) > (currentVariant ? currentVariant.price : product.price) && /* @__PURE__ */ jsx("span", { className: "text-xs font-semibold text-gray-400 line-through", children: formatPrice(currentVariant ? currentVariant.mrp : product.mrp) })
          ] }),
          activeCouponPrice && /* @__PURE__ */ jsxs("div", { className: "text-[10px] text-gray-600 mt-1 font-medium bg-green-50/70 px-1.5 py-0.5 rounded border border-green-200/70 inline-block w-fit max-w-full", children: [
            "✓ Best Price ",
            /* @__PURE__ */ jsx("span", { className: "text-green-700 font-bold", children: formatPrice(activeCouponPrice) }),
            " · Auto-applied"
          ] })
        ] }),
        /* @__PURE__ */ jsxs("div", { className: "flex gap-2 w-full sm:w-auto sm:flex-1 sm:max-w-[360px] min-w-0", children: [
          !isPDP && /* @__PURE__ */ jsx(
            Link,
            {
              href: `/product/${product.slug}`,
              onClick: closeQuickView,
              className: "flex-1 min-w-0 bg-white border border-gray-300 text-gray-800 px-3 sm:px-4 py-3 rounded-xl font-bold tracking-widest text-[10px] hover:bg-gray-50 text-center uppercase flex items-center justify-center whitespace-nowrap",
              children: "View Details"
            }
          ),
          /* @__PURE__ */ jsx(
            "button",
            {
              onClick: handleAction,
              disabled: Boolean(currentVariant && currentVariant.stock <= 0),
              className: "flex-1 min-w-0 bg-black text-white px-2.5 sm:px-4 py-3 rounded-xl font-bold uppercase tracking-widest text-[10px] hover:bg-gray-800 disabled:opacity-50 disabled:cursor-not-allowed whitespace-nowrap flex items-center justify-center gap-1",
              children: currentVariant && currentVariant.stock <= 0 ? "Out of Stock" : action === "buy" ? /* @__PURE__ */ jsxs(Fragment, { children: [
                /* @__PURE__ */ jsx("span", { children: "Buy Now @" }),
                /* @__PURE__ */ jsx("span", { className: "text-xs font-black tracking-normal", children: formatPrice(buyNowPrice) })
              ] }) : "Add to Cart"
            }
          )
        ] })
      ] })
    ] })
  ] });
}
export {
  QuickViewModal as default
};
