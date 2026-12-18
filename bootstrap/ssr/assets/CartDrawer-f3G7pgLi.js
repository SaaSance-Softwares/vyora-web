import { jsxs, jsx, Fragment } from "react/jsx-runtime";
import { useState, useRef, useCallback, useEffect, useMemo } from "react";
import { usePage, Link, router } from "@inertiajs/react";
import { ArrowLeft, X, Ruler, Check, ShoppingBag, Trash2, Minus, Plus, Sparkles, Loader2, ChevronDown, ArrowRight } from "lucide-react";
import { d as useCartDrawerStore, c as useCartStore, a as api, f as formatPrice, M as MilestoneTimeline, t as trackAddToCart } from "../ssr.js";
import "zustand";
import "zustand/middleware";
import "axios";
import "clsx";
import "tailwind-merge";
import "react-confetti";
import "swiper/react";
import "swiper/modules";
import "html5-qrcode";
import "@inertiajs/react/server";
import "react-dom/server";
function CartDrawer() {
  var _a, _b, _c, _d, _e, _f, _g;
  const { isOpen, closeCartDrawer } = useCartDrawerStore();
  const cart = useCartStore();
  const { settings: sharedSettings } = usePage().props;
  const drawerEnabled = ((_a = sharedSettings == null ? void 0 : sharedSettings.cart_drawer_enabled) != null ? _a : "1") !== "0";
  const showMilestones = ((_b = sharedSettings == null ? void 0 : sharedSettings.cart_drawer_show_milestones) != null ? _b : "1") !== "0";
  const showRecommendations = ((_c = sharedSettings == null ? void 0 : sharedSettings.cart_drawer_show_recommendations) != null ? _c : "1") !== "0";
  const drawerTitle = (sharedSettings == null ? void 0 : sharedSettings.cart_drawer_title) || "Your Bag";
  const recommendationsTitle = (sharedSettings == null ? void 0 : sharedSettings.cart_drawer_recommendations_title) || "Pairs Well With";
  const [milestones, setMilestones] = useState([]);
  const [magicCoupons, setMagicCoupons] = useState([]);
  const [recommendedProducts, setRecommendedProducts] = useState([]);
  const [nextMilestoneData, setNextMilestoneData] = useState(null);
  const [loadingRecommendations, setLoadingRecommendations] = useState(false);
  const [addingProductId, setAddingProductId] = useState(null);
  const [applyingCoupon, setApplyingCoupon] = useState(false);
  const [couponError, setCouponError] = useState(null);
  const userDismissedRef = useRef(false);
  const [selectedProduct, setSelectedProduct] = useState(null);
  const [selectedColor, setSelectedColor] = useState(null);
  const [selectedSize, setSelectedSize] = useState(null);
  const [showSizeChart, setShowSizeChart] = useState(false);
  const [sizeChartTab, setSizeChartTab] = useState("chart");
  const [addedSuccess, setAddedSuccess] = useState(false);
  const subtotal = cart.items.reduce((sum, item) => sum + Number(item.price) * (item.quantity || 1), 0);
  const totalItemsCount = cart.items.reduce((sum, item) => sum + (item.quantity || 1), 0);
  const [isBreakdownOpen, setIsBreakdownOpen] = useState(false);
  const mrpTotal = cart.items.reduce((s, i) => s + Math.max(Number(i.mrp) || 0, Number(i.price)) * (i.quantity || 1), 0);
  const mrpDiscount = mrpTotal > subtotal ? mrpTotal - subtotal : 0;
  const discount = Number((_d = cart.appliedCoupon) == null ? void 0 : _d.discountAmount) || 0;
  let shippingLabel = "Calculated at checkout";
  if ((_e = sharedSettings == null ? void 0 : sharedSettings.shipping_rules) == null ? void 0 : _e.prepaid) {
    const p = sharedSettings.shipping_rules.prepaid;
    if (p.type === "free") shippingLabel = "Free";
    else if (p.type === "included") shippingLabel = "Included";
    else if (p.type === "flat" && parseFloat(p.fee) === 0) shippingLabel = "Free";
  }
  const isTaxEnabled = (sharedSettings == null ? void 0 : sharedSettings.is_tax_enabled) == "1";
  const taxLabel = (sharedSettings == null ? void 0 : sharedSettings.tax_label) || "Tax";
  const taxInclusive = (sharedSettings == null ? void 0 : sharedSettings.tax_inclusion) === "include";
  const taxBreakdown = {};
  let trueSubtotal = 0;
  let taxAmount = 0;
  cart.items.forEach((item) => {
    const itemTotal = Number(item.price) * (item.quantity || 1);
    let itemTax = 0;
    let trueItemTotal = itemTotal;
    if (isTaxEnabled) {
      let taxRate = 0;
      if (item.tax_class && (sharedSettings == null ? void 0 : sharedSettings.taxes)) {
        const t = sharedSettings.taxes.find((tax) => tax.id === item.tax_class);
        if (t) taxRate = parseFloat(t.rate);
      }
      if (taxRate > 0) {
        if (taxInclusive) {
          trueItemTotal = itemTotal / (1 + taxRate / 100);
          itemTax = itemTotal - trueItemTotal;
        } else {
          trueItemTotal = itemTotal;
          itemTax = itemTotal * (taxRate / 100);
        }
        const rateKey = taxRate.toString();
        taxBreakdown[rateKey] = (taxBreakdown[rateKey] || 0) + itemTax;
        taxAmount += itemTax;
      }
    }
    trueSubtotal += trueItemTotal;
  });
  const estimatedTotal = Math.max(0, (taxInclusive ? subtotal : trueSubtotal + taxAmount) - discount);
  const handleClose = useCallback(() => {
    setSelectedProduct(null);
    setShowSizeChart(false);
    setAddedSuccess(false);
    closeCartDrawer();
  }, [closeCartDrawer]);
  useEffect(() => {
    if (isOpen) {
      document.body.style.overflow = "hidden";
    } else {
      document.body.style.overflow = "";
    }
    return () => {
      document.body.style.overflow = "";
    };
  }, [isOpen]);
  useEffect(() => {
    const handleKeyDown = (e) => {
      if (e.key === "Escape" && isOpen) {
        if (showSizeChart) {
          setShowSizeChart(false);
        } else if (selectedProduct) {
          setSelectedProduct(null);
        } else {
          handleClose();
        }
      }
    };
    window.addEventListener("keydown", handleKeyDown);
    return () => window.removeEventListener("keydown", handleKeyDown);
  }, [isOpen, showSizeChart, selectedProduct, handleClose]);
  useEffect(() => {
    if (!showMilestones) return;
    api.get("/api/coupons/public").then((res) => {
      const fetchedMilestones = res.data.milestone_coupons || [];
      setMilestones(fetchedMilestones);
      setMagicCoupons(res.data.magic_coupons || []);
    }).catch(() => {
    });
  }, [showMilestones]);
  const fetchRecommendations = useCallback(async () => {
    var _a2;
    if (!showRecommendations) return;
    setLoadingRecommendations(true);
    try {
      const productIds = cart.items.map((i) => i.productId).join(",");
      const res = await api.get("/api/cart/recommendations", {
        params: {
          subtotal,
          cart_product_ids: productIds
        }
      });
      if ((_a2 = res.data) == null ? void 0 : _a2.products) {
        setRecommendedProducts(res.data.products);
        setNextMilestoneData(res.data.next_milestone || null);
      }
    } catch (e) {
      console.error("Failed to load cart recommendations", e);
    } finally {
      setLoadingRecommendations(false);
    }
  }, [showRecommendations, subtotal, cart.items]);
  useEffect(() => {
    if (isOpen) {
      fetchRecommendations();
    }
  }, [isOpen, fetchRecommendations]);
  const handleApplyCoupon = async (code) => {
    var _a2, _b2;
    setApplyingCoupon(true);
    setCouponError(null);
    userDismissedRef.current = false;
    try {
      const items = cart.items.map((i) => ({
        product_id: i.productId,
        price: i.price,
        original_price: i.mrp || i.price,
        quantity: i.quantity || 1
      }));
      const res = await api.post("/api/coupons/apply", {
        code,
        cart: { subtotal, items }
      });
      if (res.data.success) {
        cart.setAppliedCoupon({
          code: res.data.data.coupon.code,
          discountAmount: Number(res.data.data.discount_amount) || 0
        });
      } else {
        setCouponError(res.data.message || "Unable to apply coupon.");
      }
    } catch (e) {
      setCouponError(((_b2 = (_a2 = e == null ? void 0 : e.response) == null ? void 0 : _a2.data) == null ? void 0 : _b2.message) || "Unable to apply coupon to these items.");
      console.error("Failed to apply milestone coupon", e);
    } finally {
      setApplyingCoupon(false);
    }
  };
  useEffect(() => {
    var _a2, _b2;
    if (!isOpen) return;
    let cancelled = false;
    setCouponError(null);
    if (cart.items.length === 0) {
      userDismissedRef.current = false;
      if (cart.appliedCoupon) {
        cart.setAppliedCoupon(null);
      }
      return;
    }
    const sub = cart.items.reduce((s, i) => s + Number(i.price) * (i.quantity || 1), 0);
    const items = cart.items.map((i) => ({
      product_id: i.productId,
      price: i.price,
      original_price: i.mrp || i.price,
      quantity: i.quantity || 1
    }));
    const eligibleMilestones = (milestones || []).filter((m) => sub >= Number(m.min_cart_value)).sort((a, b) => Number(b.min_cart_value) - Number(a.min_cart_value));
    const bestMilestone = eligibleMilestones[0];
    const currentCode = (_b2 = (_a2 = cart.appliedCoupon) == null ? void 0 : _a2.code) == null ? void 0 : _b2.toUpperCase();
    const isCurrentAMilestone = (milestones || []).some((m) => {
      var _a3;
      return ((_a3 = m.code) == null ? void 0 : _a3.toUpperCase()) === currentCode;
    });
    const isCurrentAMagic = (magicCoupons || []).some((mc) => {
      var _a3;
      return ((_a3 = mc.code) == null ? void 0 : _a3.toUpperCase()) === currentCode;
    });
    if (bestMilestone) {
      if (!cart.appliedCoupon && !userDismissedRef.current || isCurrentAMilestone || isCurrentAMagic) {
        if (currentCode !== bestMilestone.code.toUpperCase()) {
          const autoApply = async () => {
            try {
              const res = await api.post("/api/coupons/apply", {
                code: bestMilestone.code,
                cart: { subtotal: sub, items }
              });
              if (!cancelled && res.data.success) {
                cart.setAppliedCoupon({
                  code: res.data.data.coupon.code,
                  discountAmount: Number(res.data.data.discount_amount) || 0
                });
              }
            } catch (e) {
            }
          };
          autoApply();
          return () => {
            cancelled = true;
          };
        } else {
          const revalidate = async () => {
            var _a3;
            try {
              const res = await api.post("/api/coupons/apply", {
                code: bestMilestone.code,
                cart: { subtotal: sub, items }
              });
              if (cancelled) return;
              if (res.data.success) {
                const nextDiscount = Number(res.data.data.discount_amount) || 0;
                if (nextDiscount !== (Number((_a3 = cart.appliedCoupon) == null ? void 0 : _a3.discountAmount) || 0)) {
                  cart.setAppliedCoupon({
                    code: res.data.data.coupon.code,
                    discountAmount: nextDiscount
                  });
                }
              } else {
                cart.setAppliedCoupon(null);
              }
            } catch (e) {
              if (!cancelled) cart.setAppliedCoupon(null);
            }
          };
          revalidate();
          return () => {
            cancelled = true;
          };
        }
      }
    } else {
      if (isCurrentAMilestone) {
        cart.setAppliedCoupon(null);
        return;
      }
    }
    if (cart.appliedCoupon && !isCurrentAMilestone && !(bestMilestone && isCurrentAMagic)) {
      const revalidateManual = async () => {
        try {
          const res = await api.post("/api/coupons/apply", {
            code: cart.appliedCoupon.code,
            cart: { subtotal: sub, items }
          });
          if (cancelled) return;
          if (res.data.success) {
            const nextDiscount = Number(res.data.data.discount_amount) || 0;
            if (nextDiscount !== (Number(cart.appliedCoupon.discountAmount) || 0)) {
              cart.setAppliedCoupon({
                code: cart.appliedCoupon.code,
                discountAmount: nextDiscount
              });
            }
          } else {
            cart.setAppliedCoupon(null);
          }
        } catch (e) {
          if (!cancelled) cart.setAppliedCoupon(null);
        }
      };
      revalidateManual();
    }
    return () => {
      cancelled = true;
    };
  }, [isOpen, subtotal, cart.items, milestones, magicCoupons, (_f = cart.appliedCoupon) == null ? void 0 : _f.code]);
  const handleQuickAdd = async (product) => {
    var _a2, _b2, _c2, _d2, _e2, _f2, _g2, _h, _i, _j, _k;
    setAddingProductId(product.id);
    try {
      const res = await api.get(`/api/products/${product.slug}`);
      const data = res.data.data || res.data;
      const hasMultipleVariants = data.variants && data.variants.length > 1;
      const hasAttributes = (_a2 = data.variants) == null ? void 0 : _a2.some((v) => v.attributes && v.attributes.length > 0);
      if (hasMultipleVariants || hasAttributes || data.size_chart) {
        setSelectedProduct(data);
        setShowSizeChart(false);
        setAddedSuccess(false);
        const firstColor = ((_c2 = (_b2 = data.variants) == null ? void 0 : _b2.flatMap((v) => v.attributes || []).find((a) => {
          var _a3;
          return ((_a3 = a.name) == null ? void 0 : _a3.toLowerCase()) === "color";
        })) == null ? void 0 : _c2.value) || null;
        setSelectedColor(firstColor);
        const availableSizes = Array.from(new Set(
          (_d2 = data.variants) == null ? void 0 : _d2.flatMap((v) => v.attributes || []).filter((a) => {
            var _a3;
            return ((_a3 = a.name) == null ? void 0 : _a3.toLowerCase()) === "size";
          }).map((a) => a.value)
        ));
        const initialSize = availableSizes.find((sizeName) => {
          const match = data.variants.find((v) => {
            var _a3, _b3;
            const matchCol = !firstColor || ((_a3 = v.attributes) == null ? void 0 : _a3.some((a) => {
              var _a4;
              return ((_a4 = a.name) == null ? void 0 : _a4.toLowerCase()) === "color" && a.value === firstColor;
            }));
            const matchSz = (_b3 = v.attributes) == null ? void 0 : _b3.some((a) => {
              var _a4;
              return ((_a4 = a.name) == null ? void 0 : _a4.toLowerCase()) === "size" && a.value === sizeName;
            });
            return matchCol && matchSz;
          });
          return match ? match.stock === void 0 || match.stock === null || match.stock > 0 : true;
        }) || availableSizes[0] || null;
        setSelectedSize(initialSize);
      } else {
        const v = (_e2 = data.variants) == null ? void 0 : _e2[0];
        const colorAttr = (_f2 = v == null ? void 0 : v.attributes) == null ? void 0 : _f2.find((a) => {
          var _a3;
          return ((_a3 = a.name) == null ? void 0 : _a3.toLowerCase()) === "color";
        });
        const sizeAttr = (_g2 = v == null ? void 0 : v.attributes) == null ? void 0 : _g2.find((a) => {
          var _a3;
          return ((_a3 = a.name) == null ? void 0 : _a3.toLowerCase()) === "size";
        });
        const colorImg = colorAttr ? (_h = data.images) == null ? void 0 : _h.find((img) => {
          var _a3, _b3;
          return ((_a3 = img.color_id) == null ? void 0 : _a3.toString()) === ((_b3 = colorAttr.id) == null ? void 0 : _b3.toString());
        }) : null;
        cart.addItem({
          skuId: (v == null ? void 0 : v.id) || data.id,
          skuCode: (v == null ? void 0 : v.code) || void 0,
          productId: data.id,
          name: data.name,
          slug: data.slug,
          variant: (v == null ? void 0 : v.code) || "",
          price: (v == null ? void 0 : v.price) || data.price,
          mrp: (v == null ? void 0 : v.mrp) || data.mrp,
          image: (colorImg == null ? void 0 : colorImg.url) || data.image || ((_j = (_i = data.images) == null ? void 0 : _i[0]) == null ? void 0 : _j.url) || "",
          quantity: 1,
          colorName: (colorAttr == null ? void 0 : colorAttr.value) || void 0,
          colorHex: (colorAttr == null ? void 0 : colorAttr.meta) || void 0,
          sizeName: (sizeAttr == null ? void 0 : sizeAttr.value) || void 0,
          size: (sizeAttr == null ? void 0 : sizeAttr.value) || void 0,
          deliveryDate: ((_k = data.delivery_timeline) == null ? void 0 : _k.formatted_date) || void 0,
          exchangeDays: data.is_exchangeable ? data.exchange_days : null,
          returnDays: data.is_returnable ? data.return_days : null
        });
        trackAddToCart(data, 1, v == null ? void 0 : v.code);
      }
    } catch (e) {
      console.error("Failed to prepare product options", e);
    } finally {
      setAddingProductId(null);
    }
  };
  const colors = useMemo(() => {
    if (!(selectedProduct == null ? void 0 : selectedProduct.variants)) return [];
    const map = /* @__PURE__ */ new Map();
    selectedProduct.variants.forEach((v) => {
      var _a2;
      const c = (_a2 = v.attributes) == null ? void 0 : _a2.find((a) => {
        var _a3;
        return ((_a3 = a.name) == null ? void 0 : _a3.toLowerCase()) === "color";
      });
      if (c && c.value && !map.has(c.value)) {
        map.set(c.value, { id: c.id, name: c.value, hex: c.meta || void 0 });
      }
    });
    return Array.from(map.values());
  }, [selectedProduct]);
  const sizes = useMemo(() => {
    if (!(selectedProduct == null ? void 0 : selectedProduct.variants)) return [];
    const set = /* @__PURE__ */ new Set();
    selectedProduct.variants.forEach((v) => {
      var _a2;
      const s = (_a2 = v.attributes) == null ? void 0 : _a2.find((a) => {
        var _a3;
        return ((_a3 = a.name) == null ? void 0 : _a3.toLowerCase()) === "size";
      });
      if (s && s.value) set.add(s.value);
    });
    return Array.from(set);
  }, [selectedProduct]);
  const currentVariant = useMemo(() => {
    var _a2;
    if (!((_a2 = selectedProduct == null ? void 0 : selectedProduct.variants) == null ? void 0 : _a2.length)) return null;
    return selectedProduct.variants.find((v) => {
      var _a3, _b2;
      const matchColor = !selectedColor || ((_a3 = v.attributes) == null ? void 0 : _a3.some((a) => {
        var _a4;
        return ((_a4 = a.name) == null ? void 0 : _a4.toLowerCase()) === "color" && a.value === selectedColor;
      }));
      const matchSize = !selectedSize || ((_b2 = v.attributes) == null ? void 0 : _b2.some((a) => {
        var _a4;
        return ((_a4 = a.name) == null ? void 0 : _a4.toLowerCase()) === "size" && a.value === selectedSize;
      }));
      return matchColor && matchSize;
    }) || selectedProduct.variants[0];
  }, [selectedProduct, selectedColor, selectedSize]);
  const activePreviewImage = useMemo(() => {
    var _a2, _b2, _c2;
    if (!selectedProduct) return "";
    if (selectedColor) {
      const colorObj = colors.find((c) => c.name === selectedColor);
      if (colorObj) {
        const img = (_a2 = selectedProduct.images) == null ? void 0 : _a2.find((i) => {
          var _a3, _b3;
          return ((_a3 = i.color_id) == null ? void 0 : _a3.toString()) === ((_b3 = colorObj.id) == null ? void 0 : _b3.toString());
        });
        if (img == null ? void 0 : img.url) return img.url;
      }
    }
    return selectedProduct.image || ((_c2 = (_b2 = selectedProduct.images) == null ? void 0 : _b2[0]) == null ? void 0 : _c2.url) || "";
  }, [selectedProduct, selectedColor, colors]);
  const isSizeInStock = (sizeName) => {
    var _a2;
    if (!((_a2 = selectedProduct == null ? void 0 : selectedProduct.variants) == null ? void 0 : _a2.length)) return true;
    const v = selectedProduct.variants.find((v2) => {
      var _a3, _b2;
      const matchColor = !selectedColor || ((_a3 = v2.attributes) == null ? void 0 : _a3.some((a) => {
        var _a4;
        return ((_a4 = a.name) == null ? void 0 : _a4.toLowerCase()) === "color" && a.value === selectedColor;
      }));
      const matchSize = (_b2 = v2.attributes) == null ? void 0 : _b2.some((a) => {
        var _a4;
        return ((_a4 = a.name) == null ? void 0 : _a4.toLowerCase()) === "size" && a.value === sizeName;
      });
      return matchColor && matchSize;
    });
    return v ? v.stock === void 0 || v.stock === null || v.stock > 0 : false;
  };
  const sizeChartInfo = useMemo(() => {
    if (!(selectedProduct == null ? void 0 : selectedProduct.size_chart)) return null;
    let data = selectedProduct.size_chart.measurements;
    if (typeof data === "string") {
      try {
        data = JSON.parse(data);
      } catch (e) {
      }
    }
    const headers = (data == null ? void 0 : data.headers) || [];
    const rows = (data == null ? void 0 : data.rows) || [];
    return {
      name: selectedProduct.size_chart.name || "Size Guide",
      description: selectedProduct.size_chart.description,
      headers,
      rows
    };
  }, [selectedProduct]);
  const handleAddVariantToCart = () => {
    var _a2, _b2;
    if (!selectedProduct || !currentVariant) return;
    const colorObj = colors.find((c) => c.name === selectedColor);
    const colorImg = colorObj ? (_a2 = selectedProduct.images) == null ? void 0 : _a2.find((img) => {
      var _a3, _b3;
      return ((_a3 = img.color_id) == null ? void 0 : _a3.toString()) === ((_b3 = colorObj.id) == null ? void 0 : _b3.toString());
    }) : null;
    let variantLabel = "";
    if (selectedColor && selectedSize) variantLabel = `${selectedColor} - ${selectedSize}`;
    else if (selectedColor) variantLabel = selectedColor;
    else if (selectedSize) variantLabel = selectedSize;
    else if (currentVariant.code) variantLabel = currentVariant.code;
    cart.addItem({
      skuId: currentVariant.id,
      skuCode: currentVariant.code || void 0,
      productId: selectedProduct.id,
      name: selectedProduct.name,
      slug: selectedProduct.slug,
      variant: variantLabel,
      price: currentVariant.price || selectedProduct.price,
      mrp: currentVariant.mrp || selectedProduct.mrp || currentVariant.price,
      image: (colorImg == null ? void 0 : colorImg.url) || activePreviewImage || "",
      quantity: 1,
      colorName: selectedColor || void 0,
      colorHex: (colorObj == null ? void 0 : colorObj.hex) || void 0,
      sizeName: selectedSize || void 0,
      size: selectedSize || void 0,
      deliveryDate: ((_b2 = selectedProduct.delivery_timeline) == null ? void 0 : _b2.formatted_date) || void 0,
      exchangeDays: selectedProduct.is_exchangeable ? selectedProduct.exchange_days : null,
      returnDays: selectedProduct.is_returnable ? selectedProduct.return_days : null
    });
    trackAddToCart(selectedProduct, 1, currentVariant.code);
    setAddedSuccess(true);
    setTimeout(() => {
      setSelectedProduct(null);
      setShowSizeChart(false);
      setAddedSuccess(false);
    }, 500);
  };
  const handleCheckout = () => {
    handleClose();
    router.visit("/checkout");
  };
  const handleViewCart = () => {
    handleClose();
    router.visit("/cart");
  };
  if (!drawerEnabled) return null;
  return /* @__PURE__ */ jsxs(
    "div",
    {
      className: `fixed inset-0 z-50 transition-visibility duration-300 ${isOpen ? "visible pointer-events-auto" : "invisible pointer-events-none"}`,
      "aria-modal": "true",
      role: "dialog",
      children: [
        /* @__PURE__ */ jsx(
          "div",
          {
            className: `fixed inset-0 bg-black/50 backdrop-blur-xs transition-opacity duration-300 ease-out ${isOpen ? "opacity-100" : "opacity-0"}`,
            onClick: handleClose
          }
        ),
        /* @__PURE__ */ jsx("div", { className: "fixed inset-y-0 right-0 max-w-full flex pl-6 sm:pl-10", children: /* @__PURE__ */ jsxs(
          "div",
          {
            className: `w-screen max-w-md bg-white shadow-2xl flex flex-col h-full transform transition-transform duration-300 ease-in-out relative overflow-hidden ${isOpen ? "translate-x-0" : "translate-x-full"}`,
            children: [
              showSizeChart && /* @__PURE__ */ jsxs("div", { className: "absolute inset-0 z-30 bg-white flex flex-col h-full animate-in fade-in slide-in-from-right-4 duration-200", children: [
                /* @__PURE__ */ jsxs("div", { className: "p-4 sm:px-6 border-b border-gray-100 flex items-center justify-between bg-white shrink-0", children: [
                  /* @__PURE__ */ jsxs(
                    "button",
                    {
                      type: "button",
                      onClick: () => setShowSizeChart(false),
                      className: "flex items-center gap-1.5 text-xs font-bold text-gray-700 hover:text-black transition-colors",
                      children: [
                        /* @__PURE__ */ jsx(ArrowLeft, { size: 16 }),
                        /* @__PURE__ */ jsx("span", { children: "Back to Options" })
                      ]
                    }
                  ),
                  /* @__PURE__ */ jsx(
                    "button",
                    {
                      type: "button",
                      onClick: handleClose,
                      className: "p-1.5 rounded-full text-gray-400 hover:text-gray-900 hover:bg-gray-100 transition-colors",
                      children: /* @__PURE__ */ jsx(X, { size: 18 })
                    }
                  )
                ] }),
                /* @__PURE__ */ jsxs("div", { className: "flex border-b border-gray-100 shrink-0 bg-gray-50/50", children: [
                  /* @__PURE__ */ jsx(
                    "button",
                    {
                      type: "button",
                      onClick: () => setSizeChartTab("chart"),
                      className: `flex-1 py-3 text-xs font-bold transition-colors ${sizeChartTab === "chart" ? "border-b-2 border-black text-black bg-white" : "text-gray-400 hover:text-gray-700"}`,
                      children: "Size Guide Table"
                    }
                  ),
                  /* @__PURE__ */ jsx(
                    "button",
                    {
                      type: "button",
                      onClick: () => setSizeChartTab("measure"),
                      className: `flex-1 py-3 text-xs font-bold transition-colors ${sizeChartTab === "measure" ? "border-b-2 border-black text-black bg-white" : "text-gray-400 hover:text-gray-700"}`,
                      children: "How to Measure"
                    }
                  )
                ] }),
                /* @__PURE__ */ jsx("div", { className: "flex-1 overflow-y-auto p-4 sm:p-6 space-y-4", children: sizeChartTab === "chart" ? /* @__PURE__ */ jsxs("div", { className: "space-y-3", children: [
                  /* @__PURE__ */ jsxs("div", { className: "flex items-center justify-between", children: [
                    /* @__PURE__ */ jsx("h3", { className: "text-sm font-extrabold text-gray-900", children: (sizeChartInfo == null ? void 0 : sizeChartInfo.name) || "Size Guide" }),
                    /* @__PURE__ */ jsx("span", { className: "text-[10px] font-bold text-gray-400 uppercase tracking-wider", children: "All units in Inches" })
                  ] }),
                  sizeChartInfo && sizeChartInfo.rows.length > 0 ? /* @__PURE__ */ jsx("div", { className: "overflow-x-auto rounded-xl border border-gray-200 shadow-2xs", children: /* @__PURE__ */ jsxs("table", { className: "w-full text-xs text-center border-collapse", children: [
                    /* @__PURE__ */ jsx("thead", { children: /* @__PURE__ */ jsxs("tr", { className: "bg-gray-100/80 text-gray-700 font-bold uppercase text-[10px] tracking-wider", children: [
                      /* @__PURE__ */ jsx("th", { className: "py-2.5 px-3 text-left", children: "Size" }),
                      sizeChartInfo.headers.map((h) => /* @__PURE__ */ jsx("th", { className: "py-2.5 px-3", children: h }, h))
                    ] }) }),
                    /* @__PURE__ */ jsx("tbody", { className: "divide-y divide-gray-100 bg-white", children: sizeChartInfo.rows.map((row) => {
                      const rowCode = row.size_code || row.size_name || "";
                      const isSelected = (selectedSize == null ? void 0 : selectedSize.toUpperCase()) === rowCode.toUpperCase();
                      return /* @__PURE__ */ jsxs(
                        "tr",
                        {
                          onClick: () => {
                            setSelectedSize(rowCode);
                            setShowSizeChart(false);
                          },
                          className: `cursor-pointer transition-colors ${isSelected ? "bg-black text-white font-bold" : "hover:bg-gray-50 text-gray-800"}`,
                          children: [
                            /* @__PURE__ */ jsx("td", { className: "py-3 px-3 text-left font-bold whitespace-nowrap", children: /* @__PURE__ */ jsxs("span", { className: "flex items-center gap-1.5", children: [
                              /* @__PURE__ */ jsx(
                                "span",
                                {
                                  className: `w-3.5 h-3.5 rounded-full border flex items-center justify-center shrink-0 ${isSelected ? "border-white bg-white" : "border-gray-300"}`,
                                  children: isSelected && /* @__PURE__ */ jsx("span", { className: "w-1.5 h-1.5 rounded-full bg-black" })
                                }
                              ),
                              row.size_name || rowCode
                            ] }) }),
                            sizeChartInfo.headers.map((h) => {
                              var _a2, _b2, _c2;
                              return /* @__PURE__ */ jsx("td", { className: "py-3 px-3", children: (_c2 = (_b2 = (_a2 = row.measurements) == null ? void 0 : _a2[h]) != null ? _b2 : row[h]) != null ? _c2 : "-" }, h);
                            })
                          ]
                        },
                        rowCode
                      );
                    }) })
                  ] }) }) : /* @__PURE__ */ jsx("div", { className: "py-8 text-center text-xs text-gray-400 italic", children: "Standard regular fit. Order your standard size for optimal fit." }),
                  /* @__PURE__ */ jsx("p", { className: "text-[11px] text-gray-500 italic", children: "💡 Tap any row above to quickly select that size and return." })
                ] }) : /* @__PURE__ */ jsxs("div", { className: "space-y-4 text-xs text-gray-600 leading-relaxed", children: [
                  /* @__PURE__ */ jsxs("div", { className: "p-3 bg-gray-50 rounded-xl space-y-2 border border-gray-200", children: [
                    /* @__PURE__ */ jsx("h4", { className: "font-bold text-gray-900 text-xs", children: "1. Chest / Bust" }),
                    /* @__PURE__ */ jsx("p", { className: "text-[11px]", children: "Measure around the fullest part of your chest, keeping the tape horizontal under your arms." })
                  ] }),
                  /* @__PURE__ */ jsxs("div", { className: "p-3 bg-gray-50 rounded-xl space-y-2 border border-gray-200", children: [
                    /* @__PURE__ */ jsx("h4", { className: "font-bold text-gray-900 text-xs", children: "2. Length" }),
                    /* @__PURE__ */ jsx("p", { className: "text-[11px]", children: "Measure from the highest point of the shoulder down to the bottom hem of the garment." })
                  ] }),
                  /* @__PURE__ */ jsxs("div", { className: "p-3 bg-gray-50 rounded-xl space-y-2 border border-gray-200", children: [
                    /* @__PURE__ */ jsx("h4", { className: "font-bold text-gray-900 text-xs", children: "3. Shoulders" }),
                    /* @__PURE__ */ jsx("p", { className: "text-[11px]", children: "Measure horizontally across the back from one shoulder edge point to the other." })
                  ] })
                ] }) }),
                /* @__PURE__ */ jsx("div", { className: "p-4 sm:px-6 border-t border-gray-100 bg-white shrink-0", children: /* @__PURE__ */ jsx(
                  "button",
                  {
                    type: "button",
                    onClick: () => setShowSizeChart(false),
                    className: "w-full py-3 bg-black text-white text-xs font-bold rounded-xl shadow-md hover:bg-gray-800 transition-colors",
                    children: "Done & Return to Product"
                  }
                ) })
              ] }),
              selectedProduct && /* @__PURE__ */ jsxs("div", { className: "absolute inset-0 z-20 bg-white flex flex-col h-full animate-in fade-in slide-in-from-bottom-3 duration-200", children: [
                /* @__PURE__ */ jsxs("div", { className: "p-4 sm:px-6 border-b border-gray-100 flex items-center justify-between bg-white shrink-0", children: [
                  /* @__PURE__ */ jsxs(
                    "button",
                    {
                      type: "button",
                      onClick: () => setSelectedProduct(null),
                      className: "flex items-center gap-1.5 text-xs font-bold text-gray-700 hover:text-black transition-colors",
                      children: [
                        /* @__PURE__ */ jsx(ArrowLeft, { size: 16 }),
                        /* @__PURE__ */ jsx("span", { children: "Back to Bag" })
                      ]
                    }
                  ),
                  /* @__PURE__ */ jsx(
                    "button",
                    {
                      type: "button",
                      onClick: handleClose,
                      className: "p-1.5 rounded-full text-gray-400 hover:text-gray-900 hover:bg-gray-100 transition-colors",
                      children: /* @__PURE__ */ jsx(X, { size: 18 })
                    }
                  )
                ] }),
                /* @__PURE__ */ jsxs("div", { className: "flex-1 overflow-y-auto p-4 sm:p-6 space-y-6", children: [
                  /* @__PURE__ */ jsxs("div", { className: "flex gap-4 p-3.5 bg-gray-50 rounded-2xl border border-gray-100", children: [
                    /* @__PURE__ */ jsx("div", { className: "w-18 h-22 bg-white rounded-xl overflow-hidden shrink-0 border border-gray-200", children: activePreviewImage ? /* @__PURE__ */ jsx(
                      "img",
                      {
                        src: activePreviewImage,
                        alt: selectedProduct.name,
                        className: "w-full h-full object-cover"
                      }
                    ) : /* @__PURE__ */ jsx("div", { className: "w-full h-full flex items-center justify-center text-xs text-gray-300 font-bold", children: "DOPE" }) }),
                    /* @__PURE__ */ jsxs("div", { className: "flex-1 min-w-0 flex flex-col justify-center", children: [
                      /* @__PURE__ */ jsx("h3", { className: "text-sm font-extrabold text-gray-900 leading-snug line-clamp-2", children: selectedProduct.name }),
                      /* @__PURE__ */ jsxs("div", { className: "flex items-baseline gap-2 mt-1.5", children: [
                        /* @__PURE__ */ jsx("span", { className: "text-base font-extrabold text-gray-900", children: formatPrice((currentVariant == null ? void 0 : currentVariant.price) || selectedProduct.price) }),
                        ((currentVariant == null ? void 0 : currentVariant.mrp) || selectedProduct.mrp) && ((currentVariant == null ? void 0 : currentVariant.mrp) || selectedProduct.mrp) > ((currentVariant == null ? void 0 : currentVariant.price) || selectedProduct.price) ? /* @__PURE__ */ jsx("span", { className: "text-xs text-gray-400 line-through", children: formatPrice((currentVariant == null ? void 0 : currentVariant.mrp) || selectedProduct.mrp) }) : null
                      ] }),
                      ((_g = selectedProduct.delivery_timeline) == null ? void 0 : _g.formatted_date) && /* @__PURE__ */ jsxs("p", { className: "text-[10px] text-emerald-700 font-medium mt-1", children: [
                        "🚚 Delivery by ",
                        selectedProduct.delivery_timeline.formatted_date
                      ] })
                    ] })
                  ] }),
                  colors.length > 0 && /* @__PURE__ */ jsxs("div", { className: "space-y-2.5", children: [
                    /* @__PURE__ */ jsx("div", { className: "flex items-center justify-between text-xs", children: /* @__PURE__ */ jsxs("span", { className: "font-bold text-gray-900", children: [
                      "Color: ",
                      /* @__PURE__ */ jsx("span", { className: "font-normal text-gray-600", children: selectedColor || "Choose" })
                    ] }) }),
                    /* @__PURE__ */ jsx("div", { className: "flex flex-wrap gap-2.5", children: colors.map((c) => {
                      const isSelected = selectedColor === c.name;
                      return /* @__PURE__ */ jsxs(
                        "button",
                        {
                          type: "button",
                          onClick: () => setSelectedColor(c.name),
                          className: `flex items-center gap-2 px-3 py-1.5 rounded-xl border text-xs font-semibold transition-all ${isSelected ? "border-black bg-black text-white shadow-xs" : "border-gray-200 bg-white text-gray-700 hover:border-gray-400"}`,
                          children: [
                            /* @__PURE__ */ jsx(
                              "span",
                              {
                                className: `w-3.5 h-3.5 rounded-full border shadow-2xs ${isSelected ? "border-white" : "border-gray-300"}`,
                                style: { backgroundColor: c.hex || "#000" }
                              }
                            ),
                            /* @__PURE__ */ jsx("span", { children: c.name })
                          ]
                        },
                        c.name
                      );
                    }) })
                  ] }),
                  sizes.length > 0 && /* @__PURE__ */ jsxs("div", { className: "space-y-2.5", children: [
                    /* @__PURE__ */ jsxs("div", { className: "flex items-center justify-between text-xs", children: [
                      /* @__PURE__ */ jsxs("span", { className: "font-bold text-gray-900", children: [
                        "Size: ",
                        /* @__PURE__ */ jsx("span", { className: "font-normal text-gray-600", children: selectedSize || "Select a size" })
                      ] }),
                      selectedProduct.size_chart && /* @__PURE__ */ jsxs(
                        "button",
                        {
                          type: "button",
                          onClick: () => setShowSizeChart(true),
                          className: "inline-flex items-center gap-1.5 text-xs font-bold text-gray-900 hover:text-black underline underline-offset-2 transition-colors py-0.5 px-1 rounded hover:bg-gray-100",
                          children: [
                            /* @__PURE__ */ jsx(Ruler, { size: 13, className: "text-gray-500" }),
                            /* @__PURE__ */ jsx("span", { children: "Size Chart" })
                          ]
                        }
                      )
                    ] }),
                    /* @__PURE__ */ jsx("div", { className: "grid grid-cols-4 sm:grid-cols-5 gap-2", children: sizes.map((s) => {
                      const isSelected = selectedSize === s;
                      const inStock = isSizeInStock(s);
                      return /* @__PURE__ */ jsx(
                        "button",
                        {
                          type: "button",
                          disabled: !inStock,
                          onClick: () => setSelectedSize(s),
                          className: `py-2.5 px-3 rounded-xl text-xs font-bold transition-all border text-center ${isSelected ? "border-black bg-black text-white shadow-xs" : inStock ? "border-gray-200 bg-white text-gray-900 hover:border-black" : "border-gray-100 bg-gray-50 text-gray-300 line-through cursor-not-allowed"}`,
                          children: s
                        },
                        s
                      );
                    }) }),
                    currentVariant && currentVariant.stock !== void 0 && currentVariant.stock > 0 && currentVariant.stock <= 5 && /* @__PURE__ */ jsxs("p", { className: "text-[11px] font-bold text-amber-600", children: [
                      "⚡ Only ",
                      currentVariant.stock,
                      " left in stock - order soon!"
                    ] })
                  ] })
                ] }),
                /* @__PURE__ */ jsx("div", { className: "p-4 sm:px-6 border-t border-gray-100 bg-white shrink-0 shadow-[0_-4px_16px_rgba(0,0,0,0.04)]", children: /* @__PURE__ */ jsx(
                  "button",
                  {
                    type: "button",
                    onClick: handleAddVariantToCart,
                    disabled: addedSuccess || sizes.length > 0 && !selectedSize,
                    className: `w-full py-3.5 px-4 text-xs font-black uppercase tracking-wider rounded-xl shadow-md transition-all flex items-center justify-center gap-2 ${addedSuccess ? "bg-emerald-600 text-white" : sizes.length > 0 && !selectedSize ? "bg-gray-200 text-gray-400 cursor-not-allowed" : "bg-black text-white hover:bg-gray-900 active:scale-[0.99]"}`,
                    children: addedSuccess ? /* @__PURE__ */ jsxs(Fragment, { children: [
                      /* @__PURE__ */ jsx(Check, { size: 16, strokeWidth: 3 }),
                      /* @__PURE__ */ jsx("span", { children: "Added to Bag!" })
                    ] }) : sizes.length > 0 && !selectedSize ? /* @__PURE__ */ jsx("span", { children: "Please Select a Size" }) : /* @__PURE__ */ jsxs(Fragment, { children: [
                      /* @__PURE__ */ jsx("span", { children: "+ Add to Bag" }),
                      /* @__PURE__ */ jsx("span", { children: "•" }),
                      /* @__PURE__ */ jsx("span", { children: formatPrice((currentVariant == null ? void 0 : currentVariant.price) || selectedProduct.price) })
                    ] })
                  }
                ) })
              ] }),
              /* @__PURE__ */ jsxs("div", { className: "flex flex-col h-full", children: [
                /* @__PURE__ */ jsxs("div", { className: "p-4 sm:px-6 border-b border-gray-100 flex items-center justify-between bg-white z-10 shrink-0", children: [
                  /* @__PURE__ */ jsxs("div", { className: "flex items-center gap-2.5", children: [
                    /* @__PURE__ */ jsx("div", { className: "w-8 h-8 rounded-full bg-gray-100 flex items-center justify-center text-gray-900", children: /* @__PURE__ */ jsx(ShoppingBag, { size: 17, strokeWidth: 2.2 }) }),
                    /* @__PURE__ */ jsxs("div", { children: [
                      /* @__PURE__ */ jsx("h2", { className: "text-base font-extrabold text-gray-900 tracking-tight leading-none", children: drawerTitle }),
                      /* @__PURE__ */ jsxs("span", { className: "text-xs text-gray-400 font-medium", children: [
                        totalItemsCount,
                        " ",
                        totalItemsCount === 1 ? "item" : "items"
                      ] })
                    ] })
                  ] }),
                  /* @__PURE__ */ jsx(
                    "button",
                    {
                      type: "button",
                      onClick: handleClose,
                      className: "p-2 rounded-full text-gray-400 hover:text-gray-900 hover:bg-gray-100 transition-colors",
                      "aria-label": "Close cart",
                      children: /* @__PURE__ */ jsx(X, { size: 19 })
                    }
                  )
                ] }),
                /* @__PURE__ */ jsxs("div", { className: "flex-1 overflow-y-auto px-4 sm:px-6 py-4 space-y-5 divide-y divide-gray-100", children: [
                  showMilestones && milestones.length > 0 && /* @__PURE__ */ jsxs("div", { className: "pt-1 first:pt-0", children: [
                    /* @__PURE__ */ jsx(
                      MilestoneTimeline,
                      {
                        subtotal,
                        milestones,
                        appliedCoupon: cart.appliedCoupon,
                        onApply: handleApplyCoupon,
                        applying: applyingCoupon,
                        showContinueShoppingLink: false
                      }
                    ),
                    couponError && /* @__PURE__ */ jsx("p", { className: "mt-2 text-[11px] font-medium text-red-600 px-1", children: couponError })
                  ] }),
                  /* @__PURE__ */ jsx("div", { className: "pt-4 first:pt-0", children: cart.items.length === 0 ? /* @__PURE__ */ jsxs("div", { className: "py-12 text-center space-y-4", children: [
                    /* @__PURE__ */ jsx("div", { className: "w-16 h-16 mx-auto rounded-full bg-gray-50 flex items-center justify-center text-gray-300", children: /* @__PURE__ */ jsx(ShoppingBag, { size: 28 }) }),
                    /* @__PURE__ */ jsxs("div", { className: "space-y-1", children: [
                      /* @__PURE__ */ jsx("p", { className: "text-sm font-bold text-gray-900", children: "Your bag is empty" }),
                      /* @__PURE__ */ jsx("p", { className: "text-xs text-gray-400", children: "Add products to your bag to enjoy exclusive discounts." })
                    ] }),
                    /* @__PURE__ */ jsx(
                      "button",
                      {
                        type: "button",
                        onClick: handleClose,
                        className: "inline-flex items-center px-4 py-2 border border-gray-200 rounded-xl text-xs font-bold text-gray-700 bg-white hover:bg-gray-50 transition-colors shadow-xs",
                        children: "Continue Shopping"
                      }
                    )
                  ] }) : /* @__PURE__ */ jsx("div", { className: "space-y-3", children: cart.items.map((item) => /* @__PURE__ */ jsxs(
                    "div",
                    {
                      className: "flex gap-3.5 p-3 rounded-2xl border border-gray-100 bg-white hover:border-gray-200 transition-colors group",
                      children: [
                        /* @__PURE__ */ jsx(
                          Link,
                          {
                            href: `/product/${item.slug}`,
                            onClick: handleClose,
                            className: "w-16 h-20 bg-gray-50 rounded-xl overflow-hidden shrink-0 border border-gray-100 relative block",
                            children: item.image ? /* @__PURE__ */ jsx(
                              "img",
                              {
                                src: item.image,
                                alt: item.name,
                                className: "w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                              }
                            ) : /* @__PURE__ */ jsx("div", { className: "w-full h-full flex items-center justify-center text-gray-300 text-xs font-bold", children: "DOPE" })
                          }
                        ),
                        /* @__PURE__ */ jsxs("div", { className: "flex-1 min-w-0 flex flex-col justify-between", children: [
                          /* @__PURE__ */ jsxs("div", { children: [
                            /* @__PURE__ */ jsxs("div", { className: "flex justify-between items-start gap-2", children: [
                              /* @__PURE__ */ jsx(
                                Link,
                                {
                                  href: `/product/${item.slug}`,
                                  onClick: handleClose,
                                  className: "text-xs font-bold text-gray-900 hover:text-gray-600 transition-colors line-clamp-2 leading-snug",
                                  children: item.name
                                }
                              ),
                              /* @__PURE__ */ jsx(
                                "button",
                                {
                                  type: "button",
                                  onClick: () => cart.removeItem(item.skuId),
                                  className: "text-gray-300 hover:text-red-500 transition-colors p-0.5 shrink-0",
                                  title: "Remove item",
                                  children: /* @__PURE__ */ jsx(Trash2, { size: 14 })
                                }
                              )
                            ] }),
                            /* @__PURE__ */ jsxs("div", { className: "flex items-center gap-1.5 mt-1 flex-wrap", children: [
                              item.colorName && /* @__PURE__ */ jsxs("span", { className: "inline-flex items-center gap-1 text-[10px] font-semibold text-gray-600 bg-gray-100 px-2 py-0.5 rounded-md", children: [
                                /* @__PURE__ */ jsx(
                                  "span",
                                  {
                                    className: "w-2 h-2 rounded-full border border-white shadow-xs",
                                    style: { backgroundColor: item.colorHex || "#000" }
                                  }
                                ),
                                item.colorName
                              ] }),
                              item.sizeName && /* @__PURE__ */ jsxs("span", { className: "text-[10px] font-semibold text-gray-600 bg-gray-100 px-2 py-0.5 rounded-md", children: [
                                "Size ",
                                item.sizeName
                              ] })
                            ] })
                          ] }),
                          /* @__PURE__ */ jsxs("div", { className: "flex items-center justify-between mt-2 pt-1 border-t border-gray-50", children: [
                            /* @__PURE__ */ jsxs("div", { className: "flex items-center border border-gray-200 rounded-lg bg-gray-50/60 overflow-hidden", children: [
                              /* @__PURE__ */ jsx(
                                "button",
                                {
                                  type: "button",
                                  onClick: () => cart.updateQuantity(item.skuId, Math.max(1, item.quantity - 1)),
                                  className: "px-2 py-1 text-gray-500 hover:bg-gray-200 transition-colors",
                                  disabled: item.quantity <= 1,
                                  children: /* @__PURE__ */ jsx(Minus, { size: 11, strokeWidth: 2.5 })
                                }
                              ),
                              /* @__PURE__ */ jsx("span", { className: "text-xs font-extrabold text-gray-900 w-6 text-center select-none", children: item.quantity }),
                              /* @__PURE__ */ jsx(
                                "button",
                                {
                                  type: "button",
                                  onClick: () => cart.updateQuantity(item.skuId, item.quantity + 1),
                                  className: "px-2 py-1 text-gray-500 hover:bg-gray-200 transition-colors",
                                  children: /* @__PURE__ */ jsx(Plus, { size: 11, strokeWidth: 2.5 })
                                }
                              )
                            ] }),
                            /* @__PURE__ */ jsxs("div", { className: "text-right", children: [
                              /* @__PURE__ */ jsx("span", { className: "text-xs font-extrabold text-gray-900", children: formatPrice(item.price * item.quantity) }),
                              item.mrp && item.mrp > item.price ? /* @__PURE__ */ jsx("div", { className: "text-[10px] text-gray-400 line-through", children: formatPrice(item.mrp * item.quantity) }) : null
                            ] })
                          ] })
                        ] })
                      ]
                    },
                    item.skuId
                  )) }) }),
                  showRecommendations && recommendedProducts.length > 0 && /* @__PURE__ */ jsxs("div", { className: "pt-4 first:pt-0 space-y-3", children: [
                    /* @__PURE__ */ jsxs("div", { className: "flex items-center justify-between", children: [
                      /* @__PURE__ */ jsxs("div", { className: "flex items-center gap-1.5", children: [
                        /* @__PURE__ */ jsx(Sparkles, { size: 14, className: "text-amber-500 shrink-0" }),
                        /* @__PURE__ */ jsx("h3", { className: "text-xs font-bold text-gray-900 uppercase tracking-wider", children: recommendationsTitle })
                      ] }),
                      nextMilestoneData && nextMilestoneData.gap > 0 && /* @__PURE__ */ jsxs("span", { className: "text-[10px] font-extrabold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-full border border-emerald-100", children: [
                        "Add ",
                        formatPrice(nextMilestoneData.gap),
                        " for tier unlock!"
                      ] })
                    ] }),
                    /* @__PURE__ */ jsx("div", { className: "space-y-2.5", children: recommendedProducts.map((p) => {
                      const isAdding = addingProductId === p.id;
                      return /* @__PURE__ */ jsxs(
                        "div",
                        {
                          className: "flex items-center justify-between gap-3 p-2.5 rounded-xl border border-gray-200 bg-gray-50/50 hover:bg-white hover:border-gray-300 transition-all shadow-2xs group",
                          children: [
                            /* @__PURE__ */ jsx(
                              "div",
                              {
                                onClick: () => handleQuickAdd(p),
                                className: "w-12 h-14 bg-white rounded-lg overflow-hidden shrink-0 border border-gray-100 relative cursor-pointer",
                                children: p.image ? /* @__PURE__ */ jsx(
                                  "img",
                                  {
                                    src: p.image,
                                    alt: p.name,
                                    className: "w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                                  }
                                ) : /* @__PURE__ */ jsx("div", { className: "w-full h-full flex items-center justify-center text-[9px] text-gray-300 font-bold", children: "DOPE" })
                              }
                            ),
                            /* @__PURE__ */ jsxs(
                              "div",
                              {
                                onClick: () => handleQuickAdd(p),
                                className: "flex-1 min-w-0 cursor-pointer",
                                children: [
                                  /* @__PURE__ */ jsx("span", { className: "text-xs font-bold text-gray-900 hover:text-gray-600 transition-colors line-clamp-1 block truncate leading-tight", children: p.name }),
                                  /* @__PURE__ */ jsxs("div", { className: "flex items-center gap-1.5 mt-0.5", children: [
                                    /* @__PURE__ */ jsx("span", { className: "text-xs font-extrabold text-gray-900", children: formatPrice(p.price) }),
                                    p.mrp && p.mrp > p.price ? /* @__PURE__ */ jsx("span", { className: "text-[10px] text-gray-400 line-through", children: formatPrice(p.mrp) }) : null
                                  ] })
                                ]
                              }
                            ),
                            /* @__PURE__ */ jsx(
                              "button",
                              {
                                type: "button",
                                onClick: () => handleQuickAdd(p),
                                disabled: isAdding,
                                className: "inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-extrabold text-white bg-black hover:bg-gray-800 active:scale-95 transition-all shadow-xs shrink-0 disabled:opacity-50",
                                children: isAdding ? /* @__PURE__ */ jsx(Loader2, { size: 12, className: "animate-spin" }) : /* @__PURE__ */ jsxs(Fragment, { children: [
                                  /* @__PURE__ */ jsx(Plus, { size: 12, strokeWidth: 3 }),
                                  /* @__PURE__ */ jsx("span", { children: "Add" })
                                ] })
                              }
                            )
                          ]
                        },
                        p.id
                      );
                    }) })
                  ] })
                ] }),
                cart.items.length > 0 && /* @__PURE__ */ jsxs("div", { className: "p-4 sm:px-6 border-t border-gray-100 bg-white space-y-3 shrink-0 shadow-[0_-4px_16px_rgba(0,0,0,0.04)]", children: [
                  /* @__PURE__ */ jsxs(
                    "div",
                    {
                      onClick: () => setIsBreakdownOpen(!isBreakdownOpen),
                      className: "border border-gray-100 rounded-xl bg-gray-50/70 p-3 space-y-2 cursor-pointer hover:bg-gray-100/70 transition-colors select-none",
                      role: "button",
                      tabIndex: 0,
                      "aria-expanded": isBreakdownOpen,
                      onKeyDown: (e) => {
                        if (e.key === "Enter" || e.key === " ") {
                          e.preventDefault();
                          setIsBreakdownOpen(!isBreakdownOpen);
                        }
                      },
                      children: [
                        /* @__PURE__ */ jsxs(
                          "div",
                          {
                            className: "w-full flex items-center justify-between text-left group cursor-pointer",
                            children: [
                              /* @__PURE__ */ jsxs("div", { className: "flex items-center gap-1.5 cursor-pointer", children: [
                                /* @__PURE__ */ jsx("span", { className: "text-xs font-bold text-gray-800 group-hover:text-black transition-colors cursor-pointer", children: "Estimate" }),
                                /* @__PURE__ */ jsx(
                                  ChevronDown,
                                  {
                                    size: 14,
                                    className: `text-gray-500 transition-transform duration-200 transform ${isBreakdownOpen ? "rotate-180 text-black" : ""}`
                                  }
                                ),
                                mrpDiscount + discount > 0 && !isBreakdownOpen && /* @__PURE__ */ jsxs("span", { className: "text-[10px] font-extrabold text-emerald-700 bg-emerald-100/70 px-1.5 py-0.5 rounded ml-1", children: [
                                  "Save ",
                                  formatPrice(mrpDiscount + discount)
                                ] })
                              ] }),
                              /* @__PURE__ */ jsx("span", { className: "text-sm font-black text-gray-900 tracking-tight cursor-pointer", children: formatPrice(estimatedTotal) })
                            ]
                          }
                        ),
                        isBreakdownOpen && /* @__PURE__ */ jsxs(
                          "div",
                          {
                            onClick: (e) => e.stopPropagation(),
                            className: "pt-2 border-t border-gray-200/60 space-y-2 text-xs animate-in fade-in slide-in-from-top-1 duration-150 cursor-default",
                            children: [
                              /* @__PURE__ */ jsxs("div", { className: "flex justify-between text-gray-500", children: [
                                /* @__PURE__ */ jsx("span", { children: "MRP Total" }),
                                /* @__PURE__ */ jsx("span", { className: "font-medium text-gray-800", children: formatPrice(mrpTotal) })
                              ] }),
                              mrpDiscount > 0 && /* @__PURE__ */ jsxs("div", { className: "flex justify-between text-emerald-600 font-medium", children: [
                                /* @__PURE__ */ jsx("span", { children: "Discount on MRP" }),
                                /* @__PURE__ */ jsxs("span", { children: [
                                  "−",
                                  formatPrice(mrpDiscount)
                                ] })
                              ] }),
                              /* @__PURE__ */ jsxs("div", { className: "flex justify-between text-gray-600 font-medium", children: [
                                /* @__PURE__ */ jsx("span", { children: "Cart Subtotal" }),
                                /* @__PURE__ */ jsx("span", { children: formatPrice(subtotal) })
                              ] }),
                              cart.appliedCoupon && /* @__PURE__ */ jsxs("div", { className: "flex justify-between items-center text-emerald-600 font-medium", children: [
                                /* @__PURE__ */ jsxs("div", { className: "flex items-center gap-1.5", children: [
                                  /* @__PURE__ */ jsxs("span", { children: [
                                    "Coupon (",
                                    cart.appliedCoupon.code,
                                    ")"
                                  ] }),
                                  /* @__PURE__ */ jsx(
                                    "button",
                                    {
                                      type: "button",
                                      onClick: (e) => {
                                        e.stopPropagation();
                                        userDismissedRef.current = true;
                                        cart.setAppliedCoupon(null);
                                      },
                                      className: "text-gray-400 hover:text-red-500 p-0.5 rounded transition-colors cursor-pointer",
                                      title: "Remove coupon",
                                      children: /* @__PURE__ */ jsx(X, { size: 12 })
                                    }
                                  )
                                ] }),
                                /* @__PURE__ */ jsxs("span", { children: [
                                  "−",
                                  formatPrice(discount)
                                ] })
                              ] }),
                              /* @__PURE__ */ jsxs("div", { className: "flex justify-between text-gray-500", children: [
                                /* @__PURE__ */ jsx("span", { children: "Shipping" }),
                                /* @__PURE__ */ jsx("span", { className: "font-medium text-gray-700", children: shippingLabel })
                              ] }),
                              isTaxEnabled && (sharedSettings == null ? void 0 : sharedSettings.show_tax_in_cart_checkout) !== "0" && /* @__PURE__ */ jsx(Fragment, { children: Object.entries(taxBreakdown).map(([rate, amount]) => /* @__PURE__ */ jsxs("div", { className: "flex justify-between text-gray-400 text-[11px]", children: [
                                /* @__PURE__ */ jsxs("span", { children: [
                                  taxLabel,
                                  " @ ",
                                  rate,
                                  "% ",
                                  taxInclusive ? "(Included)" : "(Excluded)"
                                ] }),
                                /* @__PURE__ */ jsx("span", { children: formatPrice(amount) })
                              ] }, rate)) }),
                              /* @__PURE__ */ jsx("div", { className: "h-px bg-gray-200/80 my-1" }),
                              /* @__PURE__ */ jsxs("div", { className: "flex justify-between font-bold text-gray-900 text-xs pt-0.5", children: [
                                /* @__PURE__ */ jsx("span", { children: "Estimated Total" }),
                                /* @__PURE__ */ jsx("span", { className: "font-black text-sm", children: formatPrice(estimatedTotal) })
                              ] })
                            ]
                          }
                        )
                      ]
                    }
                  ),
                  /* @__PURE__ */ jsxs(
                    "button",
                    {
                      type: "button",
                      onClick: handleCheckout,
                      className: "w-full py-3.5 px-4 bg-black text-white text-xs font-black uppercase tracking-wider rounded-xl shadow-md hover:bg-gray-900 active:scale-[0.99] transition-all flex items-center justify-center gap-2 group cursor-pointer",
                      children: [
                        /* @__PURE__ */ jsx("span", { children: "Proceed to Checkout" }),
                        /* @__PURE__ */ jsx(ArrowRight, { size: 15, className: "group-hover:translate-x-1 transition-transform" })
                      ]
                    }
                  ),
                  /* @__PURE__ */ jsxs("div", { className: "flex items-center justify-between pt-1", children: [
                    /* @__PURE__ */ jsx(
                      "button",
                      {
                        type: "button",
                        onClick: handleViewCart,
                        className: "text-xs font-bold text-gray-500 hover:text-black underline underline-offset-4 transition-colors cursor-pointer",
                        children: "View Full Cart Details"
                      }
                    ),
                    /* @__PURE__ */ jsx("span", { className: "text-[10px] text-gray-400 font-medium", children: "🔒 Secure Checkout" })
                  ] })
                ] })
              ] })
            ]
          }
        ) })
      ]
    }
  );
}
export {
  CartDrawer
};
