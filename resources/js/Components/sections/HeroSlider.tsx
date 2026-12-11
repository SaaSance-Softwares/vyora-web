import { useId } from "react";
import { Swiper, SwiperSlide } from "swiper/react";
import { Navigation, Pagination, Autoplay } from "swiper/modules";

import { Link } from '@inertiajs/react';

import "swiper/css";
import "swiper/css/navigation";
import "swiper/css/pagination";

export default function HeroSlider({ data, sectionSettings }: { data: any, sectionSettings?: any }) {
    const id = useId();
    const sectionId = id.replace(/:/g, '');

    if (!data?.slides || data.slides.length === 0) return null;

    
            const heightClass: any = {
        auto: '',
        small: 'h-[300px] md:h-[400px]',
        medium: 'h-[400px] md:h-[600px]',
        large: 'h-[500px] md:h-[700px] lg:h-[800px]',
        fullscreen: 'h-screen'
    };
    
    const heightSetting = sectionSettings?.section_height || data.section_height || 'large';
    const isAutoHeight = heightSetting === 'auto';
    const selectedHeight = heightClass[heightSetting] ?? heightClass.large;
    
    const fitClass: any = { cover: 'object-cover', contain: 'object-contain', fill: 'object-fill' };
    const selectedFit = fitClass[data.image_fit || 'cover'] || 'object-cover';

    
    return (
        <div className={`w-full relative group/hero ${selectedHeight} ${isAutoHeight ? 'min-h-[320px] md:min-h-[480px]' : ''}`}>
            <Swiper
                modules={[Navigation, Pagination, Autoplay]}
                spaceBetween={0}
                slidesPerView={1}
                autoHeight={isAutoHeight}
                loop={true}
                navigation={{
                    prevEl: `.prev-${sectionId}`,
                    nextEl: `.next-${sectionId}`,
                }}
                pagination={{ 
                    clickable: true,
                    bulletActiveClass: '!bg-white !w-8',
                    bulletClass: 'swiper-pagination-bullet !bg-white/30 !opacity-100 !transition-all !duration-500 !rounded-full'
                }}
                autoplay={{ delay: 5000, disableOnInteraction: false }}
                className={`w-full ${isAutoHeight ? '[&_.swiper-wrapper]:!items-start' : 'h-full'}`}
            >
                {data.slides.map((slide: any, index: number) => {
                    const SlideContent = (
                        <div className={`relative w-full ${isAutoHeight ? '' : 'h-full'}`}>
                            <img
                                src={slide.image || '/placeholder.jpg'}
                                alt={slide.title || "Banner"}
                                fetchPriority={index === 0 ? "high" : "auto"}
                                loading={index === 0 ? "eager" : "lazy"}
                                decoding={index === 0 ? "sync" : "async"}
                                className={`w-full block ${isAutoHeight ? 'h-auto object-cover' : 'h-full ' + selectedFit}`}
                            />
                            {(slide.title || slide.subtitle) && (
                                <div className="absolute inset-0 flex items-center px-6 md:px-20 lg:px-32">
                                    <div className="max-w-3xl text-white">
                                        {slide.title && (
                                            <div className="space-y-6 mb-10">
                                                <h2 className="text-4xl md:text-8xl font-heading font-black leading-[0.95] animate-in fade-in slide-in-from-left-12 duration-1000">
                                                    {slide.title}
                                                </h2>
                                            </div>
                                        )}
                                        
                                        {slide.subtitle && (
                                            <p className="text-base md:text-xl mb-12 text-white/80 font-medium leading-relaxed max-w-lg animate-in fade-in slide-in-from-left-12 duration-1000 delay-200">
                                                {slide.subtitle}
                                            </p>
                                        )}
                                    </div>
                                </div>
                            )}
                        </div>
                    );

                    return (
                        <SwiperSlide key={index} className={`relative w-full ${isAutoHeight ? '' : 'h-full'}`}>
                            {slide.link ? (
                                <Link href={slide.link} className={`block w-full ${isAutoHeight ? '' : 'h-full'}`}>
                                    {SlideContent}
                                </Link>
                            ) : (
                                SlideContent
                            )}
                        </SwiperSlide>
                    );
                })}
            </Swiper>

            {/* Custom Premium Arrows */}
            <div className="hidden md:block">
                <button className={`prev-${sectionId} absolute left-8 top-1/2 -translate-y-1/2 z-20 w-14 h-14 rounded-full bg-white/10 backdrop-blur-md border border-white/20 flex items-center justify-center text-white opacity-0 group-hover/hero:opacity-100 transition-all duration-500 hover:bg-white hover:text-black shadow-2xl disabled:hidden`}>
                    <svg className="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2.5" d="M15 19l-7-7 7-7" /></svg>
                </button>
                <button className={`next-${sectionId} absolute right-8 top-1/2 -translate-y-1/2 z-20 w-14 h-14 rounded-full bg-white/10 backdrop-blur-md border border-white/20 flex items-center justify-center text-white opacity-0 group-hover/hero:opacity-100 transition-all duration-500 hover:bg-white hover:text-black shadow-2xl disabled:hidden`}>
                    <svg className="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2.5" d="M9 5l7 7-7 7" /></svg>
                </button>
            </div>
        </div>
    );
}

