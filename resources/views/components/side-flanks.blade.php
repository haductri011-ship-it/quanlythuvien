@php
    // Side flanks ambient background glow & depth particles
@endphp

<!-- ========================================================================= -->
<!-- SIDE FLANKS: HIỆU ỨNG ÁNH SÁNG AMBIENT & HỌA TIẾT KHÔNG GIAN THƯ VIỆN      -->
<!-- Quầng sáng chìm hai bên rìa tạo chiều sâu huyền ảo, không làm rối mắt    -->
<!-- ========================================================================= -->

<div class="side-flanks-wrapper select-none pointer-events-none" aria-hidden="true">
    <div class="fixed inset-0 pointer-events-none select-none overflow-hidden z-0">
        <!-- Họa tiết Dot-grid chìm 2 bên rìa -->
        <div class="absolute inset-0 bg-[radial-gradient(#94a3b8_1px,transparent_1px)] dark:bg-[radial-gradient(#334155_1.2px,transparent_1.2px)] [background-size:32px_32px] opacity-20 dark:opacity-25 [mask-image:radial-gradient(ellipse_at_center,transparent_45%,black_75%)]"></div>
        <!-- Quầng sáng xanh/tím bên trái -->
        <div class="absolute top-1/4 -left-24 w-[480px] h-[480px] bg-gradient-to-br from-indigo-500/15 via-blue-600/10 to-transparent dark:from-indigo-600/20 dark:via-blue-500/12 rounded-full blur-[100px] pointer-events-none"></div>
        <!-- Quầng sáng cam/vàng hổ phách bên phải -->
        <div class="absolute top-1/4 -right-24 w-[480px] h-[480px] bg-gradient-to-bl from-amber-500/15 via-orange-500/10 to-transparent dark:from-amber-500/18 dark:via-orange-600/12 rounded-full blur-[100px] pointer-events-none"></div>
    </div>
</div>
