/** Visa and Mastercard marks, drawn in code. */
export default function CardMarks() {
  return (
    <span className="inline-flex shrink-0 items-center gap-2" role="img" aria-label="Visa and Mastercard accepted">
      <span className="grid h-7 w-11 place-items-center rounded-md bg-white text-[13px] font-black italic tracking-tight text-[#1a1f71]">
        VISA
      </span>
      <span className="grid h-7 w-11 place-items-center rounded-md bg-white">
        <svg aria-hidden="true" viewBox="0 0 48 30" className="h-5 w-8">
          <circle cx="17" cy="15" r="12" fill="#eb001b" />
          <circle cx="31" cy="15" r="12" fill="#f79e1b" fillOpacity="0.9" />
        </svg>
      </span>
    </span>
  );
}
