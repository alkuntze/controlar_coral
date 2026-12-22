import { useId } from 'react';
import type { SVGAttributes } from 'react';

/**
 * Regente reduzido: o símbolo do Gestão de Coral (arco, coro, regente e batuta).
 * Duas cores da marca (--marca-1 e --marca-2, em app.css), que já mudam no tema escuro.
 * Com `mono`, usa uma cor só (a do texto).
 * Fonte: design/marca/regente-reduzido.svg.
 */
export default function AppLogoIcon({
    mono = false,
    ...props
}: SVGAttributes<SVGElement> & { mono?: boolean }) {
    const id = useId().replace(/:/g, '');
    const tom1 = mono ? 'currentColor' : 'var(--marca-1)';
    const tom2 = mono ? 'currentColor' : 'var(--marca-2)';

    return (
        <svg
            aria-hidden="true"
            focusable="false"
            {...props}
            viewBox="0 0 64 64"
            xmlns="http://www.w3.org/2000/svg"
        >
            <defs>
                <clipPath id={`${id}eb`}>
                    <rect x="-4" y="-4" width="72" height="68" />
                </clipPath>
                <mask
                    id={`${id}em0`}
                    maskUnits="userSpaceOnUse"
                    x="-100"
                    y="-100"
                    width="264"
                    height="264"
                >
                    <rect
                        x="-100"
                        y="-100"
                        width="264"
                        height="264"
                        fill="#fff"
                    />
                    <g
                        transform="translate(25 39) rotate(0) scale(0.8)"
                        fill="#000"
                        stroke="#000"
                        strokeWidth="2.8"
                        strokeLinejoin="round"
                    >
                        <path d="M-3.8 10L-3.8 12C-3.8 14.5 -10 14.5 -16 16.5C-24 18.5 -30 23 -30 32L-30 60L30 60L30 32C30 23 24 18.5 16 16.5C10 14.5 3.8 14.5 3.8 12L3.8 10Z" />
                        <ellipse cx="0" cy="0" rx="10.2" ry="11.4" />
                        <ellipse cx="-10.2" cy="3" rx="2.4" ry="3.6" />
                        <ellipse cx="10.2" cy="3" rx="2.4" ry="3.6" />
                    </g>
                    <g
                        transform="translate(0 0) rotate(0) scale(1)"
                        fill="#000"
                        stroke="#000"
                        strokeWidth="2.2"
                        strokeLinejoin="round"
                    >
                        <path d="M48 61.5L56.1 50.7A4.1 4.1 0 0 0 49.9 45.3L40.4 54.9A5.0 5.0 0 0 0 48 61.5Z" />
                        <path d="M57.1 47.6L54.7 32.2A3.2 3.2 0 0 0 48.3 32.8L48.9 48.4A4.1 4.1 0 0 0 57.1 47.6Z" />
                        <ellipse cx="52" cy="28.5" rx="4.90" ry="5.90" />
                        <path
                            d="M52.8 26.5L59.2 5.0"
                            strokeWidth="4.80"
                            strokeLinecap="round"
                        />
                    </g>
                </mask>
                <mask
                    id={`${id}em1`}
                    maskUnits="userSpaceOnUse"
                    x="-100"
                    y="-100"
                    width="264"
                    height="264"
                >
                    <rect
                        x="-100"
                        y="-100"
                        width="264"
                        height="264"
                        fill="#fff"
                    />
                    <g
                        transform="translate(0 0) rotate(0) scale(1)"
                        fill="#000"
                        stroke="#000"
                        strokeWidth="2.2"
                        strokeLinejoin="round"
                    >
                        <path d="M48 61.5L56.1 50.7A4.1 4.1 0 0 0 49.9 45.3L40.4 54.9A5.0 5.0 0 0 0 48 61.5Z" />
                        <path d="M57.1 47.6L54.7 32.2A3.2 3.2 0 0 0 48.3 32.8L48.9 48.4A4.1 4.1 0 0 0 57.1 47.6Z" />
                        <ellipse cx="52" cy="28.5" rx="4.90" ry="5.90" />
                        <path
                            d="M52.8 26.5L59.2 5.0"
                            strokeWidth="4.80"
                            strokeLinecap="round"
                        />
                    </g>
                </mask>
                <mask
                    id={`${id}em2`}
                    maskUnits="userSpaceOnUse"
                    x="-100"
                    y="-100"
                    width="264"
                    height="264"
                >
                    <rect
                        x="-100"
                        y="-100"
                        width="264"
                        height="264"
                        fill="#fff"
                    />
                </mask>
            </defs>
            <g clipPath={`url(#${id}eb)`}>
                <g mask={`url(#${id}em0)`}>
                    <g transform="translate(0 0) rotate(0) scale(1)">
                        <path
                            d="M4 66V43A40 40 0 0 1 32 4.8A40 40 0 0 1 60 43V66"
                            style={{ fill: tom2 }}
                        />
                    </g>
                </g>
                <g mask={`url(#${id}em1)`}>
                    <g transform="translate(25 39) rotate(0) scale(0.8)">
                        <g style={{ fill: tom1 }}>
                            <path d="M-3.8 10L-3.8 12C-3.8 14.5 -10 14.5 -16 16.5C-24 18.5 -30 23 -30 32L-30 60L30 60L30 32C30 23 24 18.5 16 16.5C10 14.5 3.8 14.5 3.8 12L3.8 10Z" />
                            <ellipse cx="0" cy="0" rx="10.2" ry="11.4" />
                            <ellipse cx="-10.2" cy="3" rx="2.4" ry="3.6" />
                            <ellipse cx="10.2" cy="3" rx="2.4" ry="3.6" />
                        </g>
                    </g>
                </g>
                <g mask={`url(#${id}em2)`}>
                    <g transform="translate(0 0) rotate(0) scale(1)">
                        <path
                            style={{ fill: tom1 }}
                            d="M48 61.5L56.1 50.7A4.1 4.1 0 0 0 49.9 45.3L40.4 54.9A5.0 5.0 0 0 0 48 61.5Z"
                        />
                        <path
                            style={{ fill: tom1 }}
                            d="M57.1 47.6L54.7 32.2A3.2 3.2 0 0 0 48.3 32.8L48.9 48.4A4.1 4.1 0 0 0 57.1 47.6Z"
                        />
                        <ellipse
                            cx="52"
                            cy="28.5"
                            rx="4.90"
                            ry="5.90"
                            style={{ fill: tom1 }}
                        />
                        <path
                            d="M52.8 26.5L59.2 5.0"
                            style={{ stroke: tom1 }}
                            strokeWidth="4.80"
                            strokeLinecap="round"
                            fill="none"
                        />
                    </g>
                </g>
            </g>
        </svg>
    );
}
