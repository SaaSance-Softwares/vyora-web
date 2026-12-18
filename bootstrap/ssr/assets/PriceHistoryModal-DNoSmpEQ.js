import { jsx, jsxs } from "react/jsx-runtime";
import { useState, useEffect } from "react";
import axios from "axios";
import { ResponsiveContainer, LineChart, CartesianGrid, XAxis, YAxis, Tooltip, Legend, Line } from "recharts";
import { X, TrendingUp, TrendingDown, Minus } from "lucide-react";
import clsx from "clsx";
import { usePage } from "@inertiajs/react";
import { f as formatPrice, g as getCurrencySymbol } from "../ssr.js";
import "zustand";
import "zustand/middleware";
import "tailwind-merge";
import "react-confetti";
import "swiper/react";
import "swiper/modules";
import "html5-qrcode";
import "@inertiajs/react/server";
import "react-dom/server";
function PriceHistoryModal({ isOpen, onClose, skuId, skuName }) {
  var _a;
  const [history, setHistory] = useState([]);
  const [loading, setLoading] = useState(false);
  const { settings } = usePage().props;
  const bgColor = (settings == null ? void 0 : settings.price_history_bg_color) || "#ffffff";
  const textColor = (settings == null ? void 0 : settings.price_history_text_color) || "#18181b";
  const salesColor = (settings == null ? void 0 : settings.price_history_sales_color) || "#10b981";
  const mrpColor = (settings == null ? void 0 : settings.price_history_mrp_color) || "#ef4444";
  const showTrend = ((_a = settings == null ? void 0 : settings.price_history_show_trend) != null ? _a : "1") === "1";
  const graphPosition = (settings == null ? void 0 : settings.price_history_graph_position) || "top";
  useEffect(() => {
    if (isOpen && skuId) {
      setLoading(true);
      axios.get(`/api/skus/${skuId}/price-history`).then((res) => {
        setHistory(res.data);
      }).catch((err) => console.error(err)).finally(() => setLoading(false));
    }
  }, [isOpen, skuId]);
  useEffect(() => {
    const handleKeyDown = (e) => {
      if (e.key === "Escape") {
        onClose();
      }
    };
    if (isOpen) {
      window.addEventListener("keydown", handleKeyDown);
    }
    return () => window.removeEventListener("keydown", handleKeyDown);
  }, [isOpen, onClose]);
  if (!isOpen) return null;
  const chartData = history.map((h) => ({
    date: new Date(h.created_at).toLocaleDateString("en-IN", { month: "short", day: "numeric" }),
    SalesPrice: parseFloat(h.price),
    MRP: h.mrp ? parseFloat(h.mrp) : null,
    fullDate: new Date(h.created_at).toLocaleString()
  }));
  const chartNode = /* @__PURE__ */ jsx("div", { className: "h-64 w-full", children: /* @__PURE__ */ jsx(ResponsiveContainer, { width: "100%", height: "100%", children: /* @__PURE__ */ jsxs(LineChart, { data: chartData, margin: { top: 5, right: 30, left: 20, bottom: 5 }, children: [
    /* @__PURE__ */ jsx(CartesianGrid, { strokeDasharray: "3 3", opacity: 0.2, stroke: textColor }),
    /* @__PURE__ */ jsx(
      XAxis,
      {
        dataKey: "fullDate",
        tickFormatter: (val) => new Date(val).toLocaleDateString("en-IN", { month: "short", day: "numeric" }),
        tick: { fontSize: 12, fill: textColor }
      }
    ),
    /* @__PURE__ */ jsx(YAxis, { tick: { fontSize: 12, fill: textColor }, domain: ["auto", "auto"], tickFormatter: (value) => `${getCurrencySymbol()}${value}` }),
    /* @__PURE__ */ jsx(
      Tooltip,
      {
        formatter: (value, name) => [`${formatPrice(value)} (${name})`, void 0],
        labelFormatter: (label, payload) => {
          var _a2, _b;
          return ((_b = (_a2 = payload == null ? void 0 : payload[0]) == null ? void 0 : _a2.payload) == null ? void 0 : _b.fullDate) || label;
        },
        contentStyle: { backgroundColor: bgColor, color: textColor, borderColor: textColor, opacity: 0.9 }
      }
    ),
    /* @__PURE__ */ jsx(Legend, { wrapperStyle: { color: textColor } }),
    /* @__PURE__ */ jsx(Line, { type: "monotone", dataKey: "SalesPrice", name: "Sales Price", stroke: salesColor, strokeWidth: 2, dot: { r: 4 }, activeDot: { r: 6 } }),
    /* @__PURE__ */ jsx(Line, { type: "monotone", dataKey: "MRP", name: "MRP", stroke: mrpColor, strokeWidth: 2, dot: { r: 4 }, activeDot: { r: 6 } })
  ] }) }) });
  const tableNode = /* @__PURE__ */ jsx("div", { className: "overflow-x-auto", children: /* @__PURE__ */ jsxs("table", { className: "w-full text-left border-collapse", style: { color: textColor }, children: [
    /* @__PURE__ */ jsx("thead", { children: /* @__PURE__ */ jsxs("tr", { style: { borderBottom: `1px solid ${textColor}33` }, children: [
      /* @__PURE__ */ jsx("th", { className: "p-3 text-sm font-semibold opacity-80", children: "Date" }),
      /* @__PURE__ */ jsx("th", { className: "p-3 text-sm font-semibold opacity-80 text-right", children: "MRP" }),
      /* @__PURE__ */ jsx("th", { className: "p-3 text-sm font-semibold opacity-80 text-right", children: "Sales Price" })
    ] }) }),
    /* @__PURE__ */ jsx("tbody", { children: history.map((record, index) => {
      const prevRecord = index > 0 ? history[index - 1] : null;
      const getTrend = (current, prev) => {
        if (!showTrend || !prev || !current) return null;
        const currNum = parseFloat(current);
        const prevNum = parseFloat(prev);
        if (currNum > prevNum) return /* @__PURE__ */ jsx(TrendingUp, { className: "w-4 h-4 text-red-500 inline ml-1" });
        if (currNum < prevNum) return /* @__PURE__ */ jsx(TrendingDown, { className: "w-4 h-4 text-green-500 inline ml-1" });
        return /* @__PURE__ */ jsx(Minus, { className: "w-4 h-4 opacity-50 inline ml-1" });
      };
      return /* @__PURE__ */ jsxs("tr", { className: "transition-colors", style: { borderBottom: `1px solid ${textColor}1A` }, children: [
        /* @__PURE__ */ jsx("td", { className: "p-3 text-sm opacity-90", children: new Date(record.created_at).toLocaleString("en-IN", { month: "short", day: "numeric", hour: "2-digit", minute: "2-digit" }) }),
        /* @__PURE__ */ jsxs("td", { className: "p-3 text-sm opacity-90 text-right", children: [
          record.mrp ? formatPrice(record.mrp) : "-",
          getTrend(record.mrp, (prevRecord == null ? void 0 : prevRecord.mrp) || null)
        ] }),
        /* @__PURE__ */ jsxs("td", { className: "p-3 text-sm font-bold text-right", children: [
          formatPrice(record.price),
          getTrend(record.price, (prevRecord == null ? void 0 : prevRecord.price) || null)
        ] })
      ] }, record.id);
    }) })
  ] }) });
  return /* @__PURE__ */ jsx(
    "div",
    {
      className: "fixed inset-0 z-[100] flex items-center justify-center bg-black/50 p-4 backdrop-blur-sm transition-all",
      onClick: onClose,
      children: /* @__PURE__ */ jsxs(
        "div",
        {
          className: "rounded-2xl shadow-xl w-full max-w-3xl overflow-hidden flex flex-col max-h-[90vh]",
          style: { backgroundColor: bgColor, color: textColor },
          onClick: (e) => e.stopPropagation(),
          children: [
            /* @__PURE__ */ jsxs("div", { className: "p-4 border-b border-black/10 dark:border-white/10 flex justify-between items-center gap-4", children: [
              /* @__PURE__ */ jsxs("h3", { className: "text-lg font-bold truncate flex-1", title: `Price History (Last 30 Days) - ${skuName}`, children: [
                "Price History (Last 30 Days) - ",
                skuName
              ] }),
              /* @__PURE__ */ jsx("button", { onClick: onClose, className: "p-2 hover:bg-black/5 dark:hover:bg-white/5 rounded-full transition-colors shrink-0", style: { color: textColor }, children: /* @__PURE__ */ jsx(X, { className: "w-5 h-5" }) })
            ] }),
            /* @__PURE__ */ jsx("div", { className: "p-6 overflow-y-auto custom-scrollbar", children: loading ? /* @__PURE__ */ jsx("div", { className: "flex justify-center items-center py-20", children: /* @__PURE__ */ jsx("div", { className: "animate-spin rounded-full h-8 w-8 border-b-2", style: { borderColor: textColor } }) }) : history.length === 0 ? /* @__PURE__ */ jsx("div", { className: "text-center py-10 opacity-70", children: "No price history available for the last 30 days." }) : /* @__PURE__ */ jsxs("div", { className: clsx("flex gap-8", graphPosition === "bottom" ? "flex-col-reverse" : "flex-col"), children: [
              chartNode,
              tableNode
            ] }) })
          ]
        }
      )
    }
  );
}
export {
  PriceHistoryModal as default
};
