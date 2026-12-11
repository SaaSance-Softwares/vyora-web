import { jsxs, jsx } from "react/jsx-runtime";
import { X } from "lucide-react";
import { Swiper, SwiperSlide } from "swiper/react";
import { Pagination, Navigation } from "swiper/modules";
import "../ssr.js";
import "zustand";
import "zustand/middleware";
import "axios";
import "react";
import "@inertiajs/react";
import "clsx";
import "tailwind-merge";
import "react-confetti";
import "react-use";
import "html5-qrcode";
import "@inertiajs/react/server";
import "react-dom/server";
function ProductImageLightbox({
  images,
  initialIndex,
  onClose,
  getImageAlt
}) {
  return /* @__PURE__ */ jsxs(
    "div",
    {
      className: "fixed inset-0 z-[100] bg-black/95 flex items-center justify-center p-4",
      onClick: onClose,
      children: [
        /* @__PURE__ */ jsx(
          "button",
          {
            type: "button",
            onClick: onClose,
            "aria-label": "Close image zoom",
            className: "absolute top-4 right-4 z-20 w-11 h-11 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center transition-colors",
            children: /* @__PURE__ */ jsx(X, { className: "w-6 h-6" })
          }
        ),
        /* @__PURE__ */ jsx(
          "div",
          {
            className: "w-full max-w-4xl h-[85vh] flex items-center justify-center",
            onClick: (e) => e.stopPropagation(),
            children: /* @__PURE__ */ jsx(
              Swiper,
              {
                initialSlide: initialIndex,
                modules: [Pagination, Navigation],
                pagination: { clickable: true },
                navigation: true,
                spaceBetween: 16,
                slidesPerView: 1,
                className: "w-full h-full",
                children: images.map((img, idx) => /* @__PURE__ */ jsx(SwiperSlide, { className: "flex items-center justify-center w-full h-full", children: img.url.match(/\.(mp4|webm|mov|qt)$/i) ? /* @__PURE__ */ jsx(
                  "video",
                  {
                    src: img.url,
                    className: "max-w-full max-h-[80vh] mx-auto my-auto object-contain rounded-xl",
                    controls: true,
                    autoPlay: true,
                    loop: true,
                    muted: true,
                    playsInline: true
                  }
                ) : /* @__PURE__ */ jsx(
                  "img",
                  {
                    src: img.url,
                    alt: getImageAlt(img, idx),
                    className: "max-w-full max-h-[80vh] mx-auto my-auto object-contain rounded-xl shadow-2xl"
                  }
                ) }, img.id || idx))
              }
            )
          }
        )
      ]
    }
  );
}
export {
  ProductImageLightbox as default
};
