import type { Metadata } from 'next';
import { Anybody, Host_Grotesk } from 'next/font/google';
import './globals.css';
import ConditionalNavbar from '@/components/ConditionalNavbar';
import AiAssistantDrawer from '@/components/AiAssistantDrawer';
import Footer from '@/components/Footer';

// Body text. Variable font, so every weight comes from one file.
const hostGrotesk = Host_Grotesk({
  subsets: ['latin'],
  variable: '--font-host-grotesk',
  display: 'swap',
});

// Headings, logo and large numbers.
const anybody = Anybody({
  subsets: ['latin'],
  variable: '--font-anybody',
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
    <html lang="en" className={`${hostGrotesk.variable} ${anybody.variable}`}>
      <body className="font-sans min-h-screen flex flex-col bg-background text-foreground antialiased">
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
