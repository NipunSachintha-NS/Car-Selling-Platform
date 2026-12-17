import { ChevronRight } from 'lucide-react';

const STEPS = ['Your details', 'Card payment', 'Done'];

export default function CheckoutSteps({ current }: { current: 0 | 1 | 2 }) {
  return (
    <ol aria-label="Checkout steps" className="flex items-center gap-2 text-sm">
      {STEPS.map((step, i) => (
        <li
          key={step}
          aria-current={i === current ? 'step' : undefined}
          className={`flex items-center gap-2 ${i === current ? 'font-bold' : 'text-muted-foreground'}`}
        >
          {i > 0 && <ChevronRight className="h-4 w-4 text-muted-foreground" aria-hidden="true" />}
          {step}
        </li>
      ))}
    </ol>
  );
}
