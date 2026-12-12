@props(['class' => 'h-8 sm:h-9 w-auto text-slate-700 dark:text-white'])

<svg viewBox="0 0 218 172" fill="currentColor" {{ $attributes->merge(['class' => $class]) }} xmlns="http://www.w3.org/2000/svg">
  <!-- Shelf -->
  <rect x="0" y="164" width="218" height="8" rx="0.5" />

  <!-- Book 1 (Leftmost, tall) -->
  <rect x="24" y="0" width="27" height="11" />
  <rect x="24" y="13" width="27" height="3" />
  <rect x="24" y="18" width="27" height="129" />
  <rect x="24" y="149" width="27" height="3" />
  <rect x="24" y="154" width="27" height="10" />

  <!-- Book 2 -->
  <rect x="52" y="38" width="29" height="15" />
  <rect x="52" y="55" width="29" height="3" />
  <rect x="52" y="60" width="29" height="81" />
  <rect x="52" y="143" width="29" height="3" />
  <rect x="52" y="148" width="29" height="16" />

  <!-- Book 3 (Leaning) -->
  <g transform="translate(82.5, 53) rotate(-13.5)">
    <rect x="0" y="0" width="26" height="12" />
    <rect x="0" y="14" width="26" height="3" />
    <rect x="0" y="19" width="26" height="74" />
    <rect x="0" y="95" width="26" height="3" />
    <rect x="0" y="100" width="26" height="14" />
  </g>

  <!-- Book 4 -->
  <rect x="138" y="45" width="28" height="13" />
  <rect x="138" y="60" width="28" height="3" />
  <rect x="138" y="65" width="28" height="83" />
  <rect x="138" y="150" width="28" height="3" />
  <rect x="138" y="155" width="28" height="9" />

  <!-- Book 5 (Rightmost) -->
  <rect x="168" y="36" width="26" height="14" />
  <rect x="168" y="52" width="26" height="3" />
  <rect x="168" y="57" width="26" height="87" />
  <rect x="168" y="146" width="26" height="3" />
  <rect x="168" y="151" width="26" height="13" />
</svg>
