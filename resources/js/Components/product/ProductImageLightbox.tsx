import { X } from 'lucide-react';
import { Swiper, SwiperSlide } from 'swiper/react';
import { Pagination, Navigation } from 'swiper/modules';
import 'swiper/css';
import 'swiper/css/pagination';
import 'swiper/css/navigation';

interface ProductImageLightboxProps {
    images: any[];
    initialIndex: number;
    onClose: () => void;
    getImageAlt: (img: any, idx: number) => string;
}

export default function ProductImageLightbox({
    images,
    initialIndex,
    onClose,
    getImageAlt,
}: ProductImageLightboxProps) {
    return (
        <div
            className="fixed inset-0 z-[100] bg-black/95 flex items-center justify-center p-4"
            onClick={onClose}
        >
            <button
                type="button"
                onClick={onClose}
                aria-label="Close image zoom"
                className="absolute top-4 right-4 z-20 w-11 h-11 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center transition-colors"
            >
                <X className="w-6 h-6" />
            </button>
            <div
                className="w-full max-w-4xl h-[85vh] flex items-center justify-center"
                onClick={(e) => e.stopPropagation()}
            >
                <Swiper
                    initialSlide={initialIndex}
                    modules={[Pagination, Navigation]}
                    pagination={{ clickable: true }}
                    navigation
                    spaceBetween={16}
                    slidesPerView={1}
                    className="w-full h-full"
                >
                    {images.map((img, idx) => (
                        <SwiperSlide key={img.id || idx} className="flex items-center justify-center w-full h-full">
                            {img.url.match(/\.(mp4|webm|mov|qt)$/i) ? (
                                <video
                                    src={img.url}
                                    className="max-w-full max-h-[80vh] mx-auto my-auto object-contain rounded-xl"
                                    controls
                                    autoPlay
                                    loop
                                    muted
                                    playsInline
                                />
                            ) : (
                                <img
                                    src={img.url}
                                    alt={getImageAlt(img, idx)}
                                    className="max-w-full max-h-[80vh] mx-auto my-auto object-contain rounded-xl shadow-2xl"
                                />
                            )}
                        </SwiperSlide>
                    ))}
                </Swiper>
            </div>
        </div>
    );
}
