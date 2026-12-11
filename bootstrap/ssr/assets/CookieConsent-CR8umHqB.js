var __defProp = Object.defineProperty;
var __defProps = Object.defineProperties;
var __getOwnPropDescs = Object.getOwnPropertyDescriptors;
var __getOwnPropSymbols = Object.getOwnPropertySymbols;
var __hasOwnProp = Object.prototype.hasOwnProperty;
var __propIsEnum = Object.prototype.propertyIsEnumerable;
var __defNormalProp = (obj, key, value) => key in obj ? __defProp(obj, key, { enumerable: true, configurable: true, writable: true, value }) : obj[key] = value;
var __spreadValues = (a, b) => {
  for (var prop in b || (b = {}))
    if (__hasOwnProp.call(b, prop))
      __defNormalProp(a, prop, b[prop]);
  if (__getOwnPropSymbols)
    for (var prop of __getOwnPropSymbols(b)) {
      if (__propIsEnum.call(b, prop))
        __defNormalProp(a, prop, b[prop]);
    }
  return a;
};
var __spreadProps = (a, b) => __defProps(a, __getOwnPropDescs(b));
import { jsx, jsxs, Fragment } from "react/jsx-runtime";
import { useState, useEffect } from "react";
import { usePage } from "@inertiajs/react";
import { Settings, X, Cookie } from "lucide-react";
import { u as useAuthStore, a as api } from "../ssr.js";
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
function CookieConsent() {
  const { props } = usePage();
  const settings = props.settings || {};
  const { user, checkAuth } = useAuthStore();
  const position = settings.cookie_widget_position === "right" ? "right" : "left";
  const themeColor = settings.cookie_widget_color || "#000000";
  const [showBanner, setShowBanner] = useState(false);
  const [isFloating, setIsFloating] = useState(false);
  const [showCustomize, setShowCustomize] = useState(false);
  const [mobileCollapsed, setMobileCollapsed] = useState(false);
  const [toggles, setToggles] = useState({
    google_analytics: false,
    meta_pixel: false,
    snapchat_pixel: false
  });
  useEffect(() => {
    const consent = localStorage.getItem("cookie_consent");
    if (!consent) {
      setShowBanner(true);
    } else {
      setIsFloating(true);
      try {
        const parsed = JSON.parse(consent);
        setToggles({
          google_analytics: !!parsed.google_analytics,
          meta_pixel: !!parsed.meta_pixel,
          snapchat_pixel: !!parsed.snapchat_pixel
        });
      } catch (e) {
        if (consent === "all") {
          setToggles({ google_analytics: true, meta_pixel: true, snapchat_pixel: true });
        }
      }
    }
  }, []);
  useEffect(() => {
    if (user == null ? void 0 : user.tracking_consent) {
      setToggles({
        google_analytics: !!user.tracking_consent.google_analytics,
        meta_pixel: !!user.tracking_consent.meta_pixel,
        snapchat_pixel: !!user.tracking_consent.snapchat_pixel
      });
      localStorage.setItem("cookie_consent", JSON.stringify(user.tracking_consent));
      window.dispatchEvent(new Event("cookie_consent_updated"));
    }
  }, [user == null ? void 0 : user.tracking_consent]);
  const savePreferences = async (prefs) => {
    localStorage.setItem("cookie_consent", JSON.stringify(prefs));
    setShowBanner(false);
    setShowCustomize(false);
    setIsFloating(true);
    window.dispatchEvent(new Event("cookie_consent_updated"));
    if (user) {
      try {
        await api.put("/api/account/profile", {
          name: user.name,
          email: user.email,
          tracking_consent: prefs
        });
        checkAuth();
      } catch (e) {
      }
    }
  };
  const addTimestamps = (prefs) => {
    const now = (/* @__PURE__ */ new Date()).toISOString();
    return __spreadProps(__spreadValues({}, prefs), {
      google_analytics_timestamp: now,
      meta_pixel_timestamp: now,
      snapchat_pixel_timestamp: now
    });
  };
  const acceptAll = () => {
    const prefs = { google_analytics: true, meta_pixel: true, snapchat_pixel: true };
    setToggles(prefs);
    savePreferences(addTimestamps(prefs));
  };
  const rejectNonEssential = () => {
    const prefs = { google_analytics: false, meta_pixel: false, snapchat_pixel: false };
    setToggles(prefs);
    savePreferences(addTimestamps(prefs));
  };
  const saveCustom = () => {
    savePreferences(addTimestamps(toggles));
  };
  if (!showBanner && !isFloating && !showCustomize) return null;
  if (showCustomize) {
    return /* @__PURE__ */ jsx("div", { className: "fixed inset-0 z-[9999] flex items-center justify-center p-4 bg-black/40 backdrop-blur-sm animate-in fade-in duration-200", children: /* @__PURE__ */ jsxs("div", { className: "bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden animate-in zoom-in-95 duration-300", children: [
      /* @__PURE__ */ jsxs("div", { className: "px-6 py-4 border-b border-gray-100 flex justify-between items-center bg-gray-50/50", children: [
        /* @__PURE__ */ jsxs("div", { className: "flex flex-col", children: [
          /* @__PURE__ */ jsxs("div", { className: "flex items-center gap-2", children: [
            /* @__PURE__ */ jsx(Settings, { className: "w-5 h-5 text-gray-700" }),
            /* @__PURE__ */ jsx("h3", { className: "font-bold text-gray-900 leading-tight", children: "Digital Personal Data Protection (DPDP)" })
          ] }),
          /* @__PURE__ */ jsx("span", { className: "text-[11px] text-gray-500 font-medium ml-7 mt-0.5 uppercase tracking-wider", children: "Privacy Preferences" })
        ] }),
        /* @__PURE__ */ jsx("button", { onClick: () => {
          setShowCustomize(false);
          setShowBanner(true);
        }, className: "p-1 hover:bg-gray-200 rounded-full transition-colors text-gray-500", children: /* @__PURE__ */ jsx(X, { className: "w-5 h-5" }) })
      ] }),
      /* @__PURE__ */ jsx("div", { className: "p-6 space-y-6", children: /* @__PURE__ */ jsxs("div", { className: "space-y-4", children: [
        /* @__PURE__ */ jsxs("div", { className: "p-3 rounded-lg border border-gray-100 flex flex-col gap-2", children: [
          /* @__PURE__ */ jsxs("div", { className: "flex justify-between items-center", children: [
            /* @__PURE__ */ jsxs("div", { children: [
              /* @__PURE__ */ jsx("span", { className: "text-sm font-semibold text-gray-900 block", children: "Strictly Necessary" }),
              /* @__PURE__ */ jsx("span", { className: "text-xs text-gray-500", children: "Required for site functionality" })
            ] }),
            /* @__PURE__ */ jsx("span", { className: "text-xs font-bold text-gray-400 bg-gray-100 px-2 py-1 rounded uppercase tracking-wider shrink-0 ml-2", children: "Always On" })
          ] }),
          /* @__PURE__ */ jsxs("details", { className: "group", children: [
            /* @__PURE__ */ jsx("summary", { className: "text-xs font-medium text-gray-900 cursor-pointer outline-none hover:underline select-none inline-block", children: "View Details" }),
            /* @__PURE__ */ jsxs("div", { className: "mt-2 text-[11px] text-gray-600 bg-gray-50 p-3 rounded leading-relaxed border border-gray-100 space-y-2", children: [
              /* @__PURE__ */ jsx("p", { children: "These local storage items and cookies are fundamental to our website's core operations. They securely maintain your shopping cart, preserve your active login session, and protect against security threats." }),
              /* @__PURE__ */ jsxs("p", { children: [
                /* @__PURE__ */ jsx("strong", { children: "Transparency Note:" }),
                " If you are browsing as a guest (not logged in), your privacy and data protection preferences—including these very settings—must be stored directly on your local device's storage. This is the only technical way for our system to remember and respect your choices during your future visits."
              ] })
            ] })
          ] })
        ] }),
        /* @__PURE__ */ jsxs("div", { className: "flex justify-between items-center p-3 rounded-lg border border-gray-100", children: [
          /* @__PURE__ */ jsxs("div", { children: [
            /* @__PURE__ */ jsx("span", { className: "text-sm font-semibold text-gray-900 block", children: "Google Analytics" }),
            /* @__PURE__ */ jsx("span", { className: "text-xs text-gray-500", children: "Anonymous traffic analysis" })
          ] }),
          /* @__PURE__ */ jsxs("label", { className: "flex items-center cursor-pointer relative", children: [
            /* @__PURE__ */ jsx("input", { type: "checkbox", className: "sr-only peer", checked: toggles.google_analytics, onChange: (e) => setToggles(__spreadProps(__spreadValues({}, toggles), { google_analytics: e.target.checked })) }),
            /* @__PURE__ */ jsx("div", { className: "w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all", style: { backgroundColor: toggles.google_analytics ? themeColor : void 0 } })
          ] })
        ] }),
        /* @__PURE__ */ jsxs("div", { className: "flex justify-between items-center p-3 rounded-lg border border-gray-100", children: [
          /* @__PURE__ */ jsxs("div", { children: [
            /* @__PURE__ */ jsx("span", { className: "text-sm font-semibold text-gray-900 block", children: "Meta Pixel" }),
            /* @__PURE__ */ jsx("span", { className: "text-xs text-gray-500", children: "Personalized Facebook/IG ads" })
          ] }),
          /* @__PURE__ */ jsxs("label", { className: "flex items-center cursor-pointer relative", children: [
            /* @__PURE__ */ jsx("input", { type: "checkbox", className: "sr-only peer", checked: toggles.meta_pixel, onChange: (e) => setToggles(__spreadProps(__spreadValues({}, toggles), { meta_pixel: e.target.checked })) }),
            /* @__PURE__ */ jsx("div", { className: "w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all", style: { backgroundColor: toggles.meta_pixel ? themeColor : void 0 } })
          ] })
        ] }),
        /* @__PURE__ */ jsxs("div", { className: "flex justify-between items-center p-3 rounded-lg border border-gray-100", children: [
          /* @__PURE__ */ jsxs("div", { children: [
            /* @__PURE__ */ jsx("span", { className: "text-sm font-semibold text-gray-900 block", children: "Snapchat Pixel" }),
            /* @__PURE__ */ jsx("span", { className: "text-xs text-gray-500", children: "Personalized Snapchat ads" })
          ] }),
          /* @__PURE__ */ jsxs("label", { className: "flex items-center cursor-pointer relative", children: [
            /* @__PURE__ */ jsx("input", { type: "checkbox", className: "sr-only peer", checked: toggles.snapchat_pixel, onChange: (e) => setToggles(__spreadProps(__spreadValues({}, toggles), { snapchat_pixel: e.target.checked })) }),
            /* @__PURE__ */ jsx("div", { className: "w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all", style: { backgroundColor: toggles.snapchat_pixel ? themeColor : void 0 } })
          ] })
        ] })
      ] }) }),
      /* @__PURE__ */ jsxs("div", { className: "px-6 py-4 border-t border-gray-100 flex justify-end gap-3 bg-gray-50/50", children: [
        /* @__PURE__ */ jsx("button", { onClick: () => {
          setShowCustomize(false);
          setShowBanner(true);
        }, className: "px-4 py-2 text-sm font-bold text-gray-600 hover:text-gray-900 transition-colors", children: "Cancel" }),
        /* @__PURE__ */ jsx("button", { onClick: saveCustom, className: "px-6 py-2 rounded-lg text-white text-sm font-bold transition-opacity hover:opacity-90 shadow-sm", style: { backgroundColor: themeColor }, children: "Save Preferences" })
      ] })
    ] }) });
  }
  if (showBanner) {
    return /* @__PURE__ */ jsxs(Fragment, { children: [
      mobileCollapsed ? /* @__PURE__ */ jsx(
        "button",
        {
          onClick: () => setMobileCollapsed(false),
          className: `md:hidden fixed top-1/2 -translate-y-1/2 ${position === "right" ? "right-0 rounded-l-lg pl-1.5 pr-1" : "left-0 rounded-r-lg pr-1.5 pl-1"} z-[9999] py-2 shadow-md flex items-center justify-center opacity-85 hover:opacity-100 transition-all active:scale-95`,
          style: { backgroundColor: themeColor },
          "aria-label": "Open Cookie Preferences",
          children: /* @__PURE__ */ jsx(Cookie, { className: "w-3 h-3 text-white shrink-0" })
        }
      ) : /* @__PURE__ */ jsxs("div", { className: "md:hidden w-full bg-gray-50 border-b border-gray-200 px-3 py-2 flex items-center justify-between gap-2 z-40", children: [
        /* @__PURE__ */ jsxs("div", { className: "flex items-center gap-1.5 min-w-0 text-[11px] text-gray-600", children: [
          /* @__PURE__ */ jsx(Cookie, { className: "w-3.5 h-3.5 shrink-0", style: { color: themeColor } }),
          /* @__PURE__ */ jsx("span", { className: "truncate font-semibold text-gray-800", children: "Your Data Protection & Cookies" }),
          /* @__PURE__ */ jsx(
            "button",
            {
              type: "button",
              onClick: () => {
                setShowBanner(false);
                setShowCustomize(true);
              },
              className: "underline font-semibold text-gray-800 shrink-0",
              children: "Manage"
            }
          )
        ] }),
        /* @__PURE__ */ jsxs("div", { className: "flex items-center gap-1.5 shrink-0", children: [
          /* @__PURE__ */ jsx(
            "button",
            {
              type: "button",
              onClick: rejectNonEssential,
              className: "px-2 py-1 rounded-md text-[10px] font-bold text-gray-700 bg-white border border-gray-300 whitespace-nowrap",
              children: "Essential"
            }
          ),
          /* @__PURE__ */ jsx(
            "button",
            {
              type: "button",
              onClick: acceptAll,
              className: "px-2.5 py-1 rounded-md text-[10px] font-bold text-white whitespace-nowrap shadow-2xs",
              style: { backgroundColor: themeColor },
              children: "Accept"
            }
          ),
          /* @__PURE__ */ jsx(
            "button",
            {
              type: "button",
              onClick: () => setMobileCollapsed(true),
              className: "p-0.5 text-gray-400 hover:text-gray-700",
              "aria-label": "Dismiss",
              children: /* @__PURE__ */ jsx(X, { className: "w-3.5 h-3.5" })
            }
          )
        ] })
      ] }),
      /* @__PURE__ */ jsxs("div", { className: `hidden md:block fixed bottom-6 ${position === "right" ? "right-6" : "left-6"} z-[9999] w-[340px] bg-white rounded-2xl shadow-2xl border border-gray-100 p-6 animate-in slide-in-from-bottom-8 duration-500`, children: [
        /* @__PURE__ */ jsxs("div", { className: "flex items-start gap-3 mb-4", children: [
          /* @__PURE__ */ jsx("div", { className: "w-10 h-10 rounded-full flex items-center justify-center shrink-0", style: { backgroundColor: `${themeColor}15` }, children: /* @__PURE__ */ jsx(Cookie, { className: "w-5 h-5", style: { color: themeColor } }) }),
          /* @__PURE__ */ jsxs("div", { children: [
            /* @__PURE__ */ jsx("h3", { className: "text-sm font-bold text-gray-900 mb-1", children: "Your Data Protection & Cookies" }),
            /* @__PURE__ */ jsxs("p", { className: "text-[11px] text-gray-500 leading-relaxed", children: [
              "We use cookies to improve your experience.",
              /* @__PURE__ */ jsx("a", { href: "/cookie-policy", className: "underline ml-1 hover:text-gray-900", children: "Read policy" })
            ] })
          ] })
        ] }),
        /* @__PURE__ */ jsxs("div", { className: "flex flex-col gap-2", children: [
          /* @__PURE__ */ jsx("button", { onClick: acceptAll, className: "w-full py-2.5 rounded-xl text-white text-xs font-bold uppercase tracking-wider transition-opacity hover:opacity-90 shadow-sm", style: { backgroundColor: themeColor }, children: "Accept All" }),
          /* @__PURE__ */ jsxs("div", { className: "flex gap-2", children: [
            /* @__PURE__ */ jsx("button", { onClick: rejectNonEssential, className: "flex-1 py-2.5 rounded-xl text-gray-600 bg-gray-50 border border-gray-200 text-xs font-bold uppercase tracking-wider hover:bg-gray-100 transition-colors", children: "Essential Only" }),
            /* @__PURE__ */ jsx("button", { onClick: () => {
              setShowBanner(false);
              setShowCustomize(true);
            }, className: "flex-1 py-2.5 rounded-xl text-gray-600 bg-gray-50 border border-gray-200 text-xs font-bold uppercase tracking-wider hover:bg-gray-100 transition-colors", children: "Customize" })
          ] })
        ] })
      ] })
    ] });
  }
  if (isFloating) {
    return /* @__PURE__ */ jsxs(Fragment, { children: [
      /* @__PURE__ */ jsx(
        "button",
        {
          onClick: () => {
            setShowBanner(true);
            setIsFloating(false);
            setMobileCollapsed(false);
          },
          className: `md:hidden fixed top-1/2 -translate-y-1/2 ${position === "right" ? "right-0 rounded-l-lg pl-1.5 pr-1" : "left-0 rounded-r-lg pr-1.5 pl-1"} z-[9999] py-2 shadow-md flex items-center justify-center opacity-85 hover:opacity-100 transition-all active:scale-95`,
          style: { backgroundColor: themeColor },
          "aria-label": "Open Cookie Preferences",
          children: /* @__PURE__ */ jsx(Cookie, { className: "w-3 h-3 text-white shrink-0" })
        }
      ),
      /* @__PURE__ */ jsx(
        "button",
        {
          onClick: () => {
            setShowBanner(true);
            setIsFloating(false);
          },
          className: `hidden md:flex fixed bottom-6 ${position === "right" ? "right-6" : "left-6"} z-[9999] w-12 h-12 rounded-full shadow-lg items-center justify-center hover:scale-110 transition-transform`,
          style: { backgroundColor: themeColor },
          "aria-label": "Cookie Preferences",
          children: /* @__PURE__ */ jsx(Cookie, { className: "w-5 h-5 text-white" })
        }
      )
    ] });
  }
  return null;
}
export {
  CookieConsent as default
};
