import type { Metadata } from 'next';
import { Poppins, Playfair_Display } from 'next/font/google';
import './globals.css';
import ConditionalNavbar from '@/components/ConditionalNavbar';
import AiAssistantDrawer from '@/components/AiAssistantDrawer';
import Footer from '@/components/Footer';

const poppins = Poppins({
  subsets: ['latin'],
  weight: ['300', '400', '500', '600', '700', '800'],
  variable: '--font-poppins-loaded',
  display: 'swap',
});

const playfair = Playfair_Display({
  subsets: ['latin'],
  weight: ['600', '700', '800', '900'],
  variable: '--font-playfair-loaded',
  display: 'swap',
});

export const metadata: Metadata = {
  title: 'AutoMart - Car Selling Platform',
  description: 'Verified vehicles available for inspection across Sri Lanka',
};

export default function RootLayout({
  children,
}: Readonly<{
  children: React.ReactNode;
}>) {
  return (
    <html lang="en" className={`${poppins.variable} ${playfair.variable}`}>
      <body className="font-poppins min-h-screen flex flex-col bg-slate-50 text-slate-900 antialiased">
        <ConditionalNavbar />
        <div className="flex-1">
          {children}
        </div>
        <Footer />
        <AiAssistantDrawer />
      </body>
    </html>
  );
}
