import { jsxs, jsx } from "react/jsx-runtime";
import { usePage } from "@inertiajs/react";
import { b as useUIStore, L as LoginForm, R as RegisterForm } from "../ssr.js";
import { X } from "lucide-react";
import { useState, useEffect } from "react";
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
function AuthModal() {
  const { isAuthModalOpen, authView, closeAuthModal, setAuthView } = useUIStore();
  const { settings } = usePage().props;
  const [mounted, setMounted] = useState(false);
  useEffect(() => {
    setMounted(true);
  }, []);
  useEffect(() => {
    const handleEsc = (e) => {
      if (e.key === "Escape") closeAuthModal();
    };
    window.addEventListener("keydown", handleEsc);
    return () => window.removeEventListener("keydown", handleEsc);
  }, [closeAuthModal]);
  if (!mounted || !isAuthModalOpen) return null;
  const parse = (val) => {
    if (typeof val === "string") {
      try {
        return JSON.parse(val);
      } catch (e) {
        return {};
      }
    }
    return val || {};
  };
  const authAppearance = parse(settings.auth_appearance);
  return /* @__PURE__ */ jsxs("div", { className: "fixed inset-0 z-[100] flex items-center justify-center p-4", children: [
    /* @__PURE__ */ jsx(
      "div",
      {
        className: "absolute inset-0 bg-black/40 backdrop-blur-sm transition-opacity",
        onClick: closeAuthModal
      }
    ),
    /* @__PURE__ */ jsxs(
      "div",
      {
        className: "relative w-full max-w-[440px] bg-white shadow-2xl animate-in fade-in zoom-in duration-300",
        style: {
          borderRadius: authAppearance.border_radius ? `${authAppearance.border_radius}px` : "24px",
          borderColor: authAppearance.border_color,
          borderWidth: authAppearance.border_color ? "1px" : "0px"
        },
        children: [
          /* @__PURE__ */ jsx(
            "button",
            {
              onClick: closeAuthModal,
              className: "absolute top-5 right-5 z-10 p-2 rounded-full hover:bg-gray-100 transition-colors text-gray-400 hover:text-black",
              children: /* @__PURE__ */ jsx(X, { className: "w-5 h-5" })
            }
          ),
          /* @__PURE__ */ jsx("div", { className: "p-8", children: authView === "login" ? /* @__PURE__ */ jsx(
            LoginForm,
            {
              settings,
              isModal: true,
              onSuccess: closeAuthModal,
              onSwitchToRegister: () => setAuthView("register")
            }
          ) : /* @__PURE__ */ jsx(
            RegisterForm,
            {
              settings,
              isModal: true,
              onSuccess: closeAuthModal,
              onSwitchToLogin: () => setAuthView("login")
            }
          ) })
        ]
      }
    )
  ] });
}
export {
  AuthModal as default
};
