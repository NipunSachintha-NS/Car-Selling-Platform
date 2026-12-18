'use client';

import { useState, useRef, useEffect } from 'react';
import Link from 'next/link';
import { usePathname } from 'next/navigation';
import { isStandalonePage } from '@/lib/site-chrome';
import { apiFetch } from '@/lib/api';
import { 
  Bot, 
  X, 
  Send, 
  Sparkles, 
  RefreshCw
} from 'lucide-react';

interface MatchedVehicle {
  id: number;
  title: string;
  brand: string;
  price: number;
  fuel_type: string;
  transmission: string;
  primary_image_url: string;
  recommendation_reason?: string;
}

interface Message {
  id: string;
  sender: 'user' | 'bot';
  text: string;
  vehicles?: MatchedVehicle[];
  /** The search behind this reply, sent back so "only Toyota" or "show me more" builds on it. */
  search?: string;
  timestamp: string;
}

const ASK_EVENT = 'automart:ask-assistant';

/** Opens the assistant from anywhere on the page, and sends the question if there is one. */
export function askAssistant(question: string) {
  window.dispatchEvent(new CustomEvent(ASK_EVENT, { detail: question }));
}

export default function AiAssistantDrawer() {
  const pathname = usePathname();

  if (isStandalonePage(pathname)) {
    return null;
  }

  return <AssistantDrawerContent />;
}

function AssistantDrawerContent() {
  const [isOpen, setIsOpen] = useState(false);
  const [input, setInput] = useState('');
  const [loading, setLoading] = useState(false);
  const [messages, setMessages] = useState<Message[]>([
    {
      id: 'welcome-1',
      sender: 'bot',
      text: 'Hello! I am AutoMart AI Assistant. How can I help you find your vehicle today?',
      timestamp: 'Just now',
    },
  ]);

  const messagesEndRef = useRef<HTMLDivElement | null>(null);
  const messageIdRef = useRef(1);

  useEffect(() => {
    messagesEndRef.current?.scrollIntoView({ behavior: 'smooth' });
  }, [messages, loading]);

  const nextMessageId = () => {
    messageIdRef.current += 1;
    return `message-${messageIdRef.current}`;
  };

  const handleSendMessage = async (textToSend?: string) => {
    const query = (textToSend || input).trim();
    if (!query || loading) return;

    const userMsg: Message = {
      id: nextMessageId(),
      sender: 'user',
      text: query,
      timestamp: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }),
    };

    setMessages((prev) => [...prev, userMsg]);
    setInput('');
    setLoading(true);

    const shownLists = [...messages].reverse().filter((m) => m.sender === 'bot' && m.vehicles?.length);
    const latestShown = shownLists[0];
    // Keep the latest multi-car list so "2nd one" still works after a single car was shown
    const latestList = shownLists.find((m) => (m.vehicles?.length ?? 0) > 1);
    const latestSearch = [...messages].reverse().find((m) => m.sender === 'bot' && m.search)?.search;

    try {
      const res = await apiFetch('/api/ai/chat', {
        method: 'POST',
        body: JSON.stringify({
          message: query,
          context_vehicle_ids: latestShown?.vehicles?.map((v) => v.id) ?? [],
          list_vehicle_ids: latestList?.vehicles?.map((v) => v.id) ?? [],
          ...(latestSearch ? { search_context: latestSearch } : {}),
        }),
      });

      if (res.ok) {
        const json = await res.json();
        const botMsg: Message = {
          id: nextMessageId(),
          sender: 'bot',
          text: json.reply,
          vehicles: json.vehicles || [],
          search: typeof json.search === 'string' ? json.search : undefined,
          timestamp: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }),
        };
        setMessages((prev) => [...prev, botMsg]);
      } else if (res.status === 429 || res.status === 422) {
        setMessages((prev) => [
          ...prev,
          {
            id: nextMessageId(),
            sender: 'bot',
            text:
              res.status === 429
                ? "You're sending messages a little fast. Please wait a minute and try again."
                : 'Sorry, I could not read that message. Please keep it under 1,000 characters and try again.',
            timestamp: 'Just now',
          },
        ]);
      } else {
        throw new Error(`Assistant API request failed with HTTP ${res.status}.`);
      }
    } catch {
      setMessages((prev) => [
        ...prev,
        {
          id: nextMessageId(),
          sender: 'bot',
          text:
            process.env.NODE_ENV === 'development'
              ? 'Assistant API request failed. Check NEXT_PUBLIC_API_URL and confirm the AutoMart Laravel backend is running.'
              : 'Sorry, the assistant service is unavailable right now. Please try again shortly.',
          timestamp: 'Just now',
        },
      ]);
    } finally {
      setLoading(false);
    }
  };

  // Re-subscribes on every render so the listener always sees the current chat.
  useEffect(() => {
    const onAsk = (e: Event) => {
      setIsOpen(true);
      const question = (e as CustomEvent<string>).detail;
      if (question) void handleSendMessage(question);
    };
    window.addEventListener(ASK_EVENT, onAsk);
    return () => window.removeEventListener(ASK_EVENT, onAsk);
  });

  return (
    <>
      {/* 1. Floating Trigger Button */}
      <button
        onClick={() => setIsOpen(true)}
        className="fixed bottom-6 right-6 w-12 h-12 rounded-full bg-red-600 hover:bg-red-500 text-white flex items-center justify-center shadow-xl shadow-red-600/30 transition-transform active:scale-95 z-40 group"
        aria-label="Open AI Assistant"
      >
        <Sparkles className="w-5 h-5 group-hover:rotate-12 transition-transform" />
      </button>

      {/* 2. Slide-over Backdrop */}
      {isOpen && (
        <div 
          onClick={() => setIsOpen(false)} 
          className="fixed inset-0 bg-black/60 backdrop-blur-xs z-50 transition-opacity" 
        />
      )}

      {/* 3. Slide-over AI Drawer */}
      <div
        className={`fixed top-0 right-0 h-full w-full sm:w-[420px] bg-[#0c0d12] border-l border-[#1a1b22] z-50 flex flex-col shadow-2xl transition-transform duration-300 font-sans text-xs ${
          isOpen ? 'translate-x-0' : 'translate-x-full'
        }`}
      >
        {/* Drawer Header */}
        <div className="h-16 px-5 border-b border-[#1a1b22] flex items-center justify-between bg-[#0e0f16]">
          <div className="flex items-center gap-3">
            <div className="w-8 h-8 rounded-xl bg-red-600/10 border border-red-500/20 text-red-500 flex items-center justify-center">
              <Bot className="w-4 h-4" />
            </div>
            <div>
              <h3 className="font-display text-sm font-bold text-white flex items-center gap-1.5">
                AutoMart AI Assistant
              </h3>
              <span className="text-[10px] text-emerald-400 flex items-center gap-1">
                <span className="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse" />
                Live Showroom Inventory
              </span>
            </div>
          </div>

          <button
            onClick={() => setIsOpen(false)}
            className="p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-white/5 transition"
          >
            <X className="w-4 h-4" />
          </button>
        </div>

        {/* Messages Scroll Area */}
        <div className="flex-1 overflow-y-auto p-4 space-y-4">
          {messages.map((m) => (
            <div
              key={m.id}
              className={`flex flex-col ${m.sender === 'user' ? 'items-end' : 'items-start'}`}
            >
              <div
                className={`max-w-[85%] rounded-2xl p-3.5 leading-relaxed ${
                  m.sender === 'user'
                    ? 'bg-red-600 text-white rounded-br-xs'
                    : 'bg-[#151720] border border-white/5 text-slate-200 rounded-bl-xs'
                }`}
              >
                <p className="text-xs">{m.text}</p>

                {/* Render Attached Car Cards */}
                {m.vehicles && m.vehicles.length > 0 && (
                  <div className="mt-3 space-y-2">
                    {m.vehicles.map((car) => (
                      <Link
                        key={car.id}
                        href={`/vehicles/${car.id}`}
                        target="_blank"
                        className="block bg-[#0e0f14] border border-white/10 hover:border-red-500/40 rounded-xl p-2 transition group"
                      >
                        <div className="flex items-center gap-2.5">
                          <img
                            src={car.primary_image_url}
                            alt={car.title}
                            className="w-12 h-10 object-cover rounded-lg flex-shrink-0"
                          />
                          <div className="flex-1 min-w-0">
                            <span className="font-semibold text-white block truncate group-hover:text-red-400 transition">
                              {car.title}
                            </span>
                            {car.recommendation_reason && (
                              <p className="mt-1 text-[10px] text-slate-500 line-clamp-2">
                                {car.recommendation_reason}
                              </p>
                            )}
                            <div className="flex items-center justify-between mt-0.5">
                              <span className="text-[10px] text-slate-400">
                                {car.fuel_type} &bull; {car.transmission}
                              </span>
                              <span className="text-[11px] font-bold text-red-400">
                                LKR {(car.price / 100000).toFixed(2)} Lk
                              </span>
                            </div>
                          </div>
                        </div>
                      </Link>
                    ))}
                  </div>
                )}
              </div>
              <span className="text-[9px] text-slate-600 mt-1 px-1">{m.timestamp}</span>
            </div>
          ))}

          {loading && (
            <div className="flex items-center gap-2 text-slate-500 p-2 text-[11px]">
              <RefreshCw className="w-3 h-3 animate-spin text-red-500" />
              <span>Matching vehicles in stock...</span>
            </div>
          )}

          <div ref={messagesEndRef} />
        </div>

        {/* Input Bar */}
        <div className="p-3 border-t border-[#1a1b22] bg-[#0e0f16]">
          <form
            onSubmit={(e) => {
              e.preventDefault();
              handleSendMessage();
            }}
            className="flex items-center gap-2"
          >
            <input
              type="text"
              placeholder="Ask about hybrids, budgets, or models..."
              value={input}
              maxLength={1000}
              onChange={(e) => setInput(e.target.value)}
              className="flex-1 bg-[#151720] border border-[#1f222e] rounded-xl px-3.5 py-2.5 text-white placeholder-slate-500 focus:outline-none focus:border-red-600 text-xs transition"
            />
            <button
              type="submit"
              disabled={!input.trim() || loading}
              className="p-2.5 bg-red-600 hover:bg-red-500 disabled:opacity-40 text-white rounded-xl transition shadow-md shadow-red-600/20"
            >
              <Send className="w-3.5 h-3.5" />
            </button>
          </form>
        </div>
      </div>
    </>
  );
}
