import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Sheet, SheetContent, SheetTrigger } from '@/components/ui/sheet';
import { Tooltip, TooltipContent, TooltipTrigger } from '@/components/ui/tooltip';
import { User } from '@/types';
import { Link, usePage } from '@inertiajs/react';
import {
    CalendarDays,
    ChevronDown,
    FileText,
    History,
    LayoutDashboard,
    LogOut,
    Menu,
    QrCode,
    Settings,
    Users,
} from 'lucide-react';
import { useState } from 'react';

interface AppLayoutProps {
    children: React.ReactNode;
    user: User;
}

interface NavItem {
    label: string;
    href: string;
    icon: React.ReactNode;
    adminOnly?: boolean;
}

const navItems: NavItem[] = [
    {
        label: 'Dashboard',
        href: '/dashboard',
        icon: <LayoutDashboard className="h-5 w-5" />,
    },
    {
        label: 'Riwayat',
        href: '/attendance/history',
        icon: <History className="h-5 w-5" />,
    },
    {
        label: 'Jadwal',
        href: '/events',
        icon: <CalendarDays className="h-5 w-5" />,
    },
    {
        label: 'Scan QR',
        href: '/attendance/scan',
        icon: <QrCode className="h-5 w-5" />,
    },
    {
        label: 'Manajemen Pegawai',
        href: '/admin/pegawai',
        icon: <Users className="h-5 w-5" />,
        adminOnly: true,
    },
    {
        label: 'Laporan',
        href: '/admin/reports',
        icon: <FileText className="h-5 w-5" />,
        adminOnly: true,
    },
];

export function AppLayout({ children, user }: AppLayoutProps) {
    const [mobileMenuOpen, setMobileMenuOpen] = useState(false);
    const { url } = usePage();
    const isAdmin = user.role === 'admin';

    const filteredNavItems = navItems.filter(
        (item) => !item.adminOnly || isAdmin
    );

    const NavLink = ({
        item,
        mobile = false,
    }: {
        item: NavItem;
        mobile?: boolean;
    }) => {
        const isActive = url.startsWith(item.href);

        if (mobile) {
            return (
                <Link
                    href={item.href}
                    className={`flex items-center gap-3 rounded-lg px-4 py-3 text-sm font-medium transition-colors ${
                        isActive
                            ? 'bg-[#1a5276] text-white'
                            : 'text-gray-700 hover:bg-gray-100'
                    }`}
                    onClick={() => setMobileMenuOpen(false)}
                >
                    {item.icon}
                    {item.label}
                </Link>
            );
        }

        return (
            <Tooltip>
                <TooltipTrigger asChild>
                    <Link
                        href={item.href}
                        className={`flex items-center gap-3 rounded-lg px-4 py-3 text-sm font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#1a5276] ${
                            isActive
                                ? 'bg-[#1a5276] text-white'
                                : 'text-gray-700 hover:bg-gray-100'
                        }`}
                    >
                        {item.icon}
                        <span className="sr-only lg:not-sr-only lg:inline">
                            {item.label}
                        </span>
                    </Link>
                </TooltipTrigger>
                <TooltipContent side="right" className="lg:hidden">
                    {item.label}
                </TooltipContent>
            </Tooltip>
        );
    };

    return (
        <div className="flex min-h-screen flex-col lg:flex-row">
            {/* Skip to main content link */}
            <a
                href="#main-content"
                className="skip-link"
            >
                Langsung ke konten utama
            </a>

            {/* Mobile Header */}
            <header className="sticky top-0 z-50 border-b bg-white lg:hidden">
                <div className="flex h-16 items-center justify-between px-4">
                    <Link
                        href="/dashboard"
                        className="flex items-center gap-2 font-bold text-[#1a5276]"
                    >
                        <QrCode className="h-6 w-6" />
                        <span>SIKADIS</span>
                    </Link>
                    <Sheet
                        open={mobileMenuOpen}
                        onOpenChange={setMobileMenuOpen}
                    >
                        <SheetTrigger asChild>
                            <Button
                                variant="ghost"
                                size="icon"
                                aria-label="Buka menu navigasi"
                            >
                                <Menu className="h-6 w-6" />
                            </Button>
                        </SheetTrigger>
                        <SheetContent
                            side="left"
                            className="w-72 bg-white"
                        >
                            <div className="mb-6 flex items-center gap-2 px-2">
                                <QrCode className="h-6 w-6 text-[#1a5276]" />
                                <span className="font-bold text-[#1a5276]">
                                    SIKADIS
                                </span>
                            </div>
                            <nav
                                className="flex flex-col gap-1"
                                aria-label="Navigasi mobile"
                            >
                                {filteredNavItems.map((item) => (
                                    <NavLink
                                        key={item.href}
                                        item={item}
                                        mobile
                                    />
                                ))}
                            </nav>
                        </SheetContent>
                    </Sheet>
                </div>
            </header>

            {/* Desktop Sidebar */}
            <aside className="sticky top-0 hidden h-screen w-64 flex-col border-r bg-white lg:flex">
                {/* Logo */}
                <div className="flex h-16 items-center gap-2 border-b px-6">
                    <QrCode className="h-6 w-6 text-[#1a5276]" />
                    <span className="text-lg font-bold text-[#1a5276]">
                        SIKADIS
                    </span>
                </div>

                {/* Navigation */}
                <nav
                    className="flex-1 overflow-y-auto px-4 py-4"
                    aria-label="Navigasi desktop"
                >
                    <div className="flex flex-col gap-1">
                        {filteredNavItems.map((item) => (
                            <NavLink key={item.href} item={item} />
                        ))}
                    </div>
                </nav>

                {/* User Menu */}
                <div className="border-t p-4">
                    <DropdownMenu>
                        <DropdownMenuTrigger asChild>
                            <Button
                                variant="ghost"
                                className="w-full justify-start gap-3 px-2"
                                aria-label={`Menu pengguna ${user.name}`}
                            >
                                <div className="flex h-8 w-8 items-center justify-center rounded-full bg-[#1a5276] text-sm font-medium text-white">
                                    {user.name.charAt(0).toUpperCase()}
                                </div>
                                <div className="flex-1 text-left">
                                    <p className="truncate text-sm font-medium">
                                        {user.name}
                                    </p>
                                    <p className="truncate text-xs text-gray-500">
                                        {user.nip || user.email}
                                    </p>
                                </div>
                                <ChevronDown className="h-4 w-4 text-gray-400" />
                            </Button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="end" className="w-56">
                            <div className="px-2 py-1.5">
                                <p className="text-sm font-medium">{user.name}</p>
                                <p className="text-xs text-gray-500">
                                    {user.email}
                                </p>
                            </div>
                            <DropdownMenuSeparator />
                            <DropdownMenuItem asChild>
                                <Link href="/profile" className="cursor-pointer">
                                    <Settings className="mr-2 h-4 w-4" />
                                    Pengaturan Profil
                                </Link>
                            </DropdownMenuItem>
                            <DropdownMenuSeparator />
                            <DropdownMenuItem asChild>
                                <Link
                                    href="/logout"
                                    method="post"
                                    as="button"
                                    className="w-full cursor-pointer text-red-600 focus:text-red-600"
                                >
                                    <LogOut className="mr-2 h-4 w-4" />
                                    Keluar
                                </Link>
                            </DropdownMenuItem>
                        </DropdownMenuContent>
                    </DropdownMenu>
                </div>
            </aside>

            {/* Main Content */}
            <main
                id="main-content"
                className="flex-1 bg-gray-50 focus:outline-none"
                tabIndex={-1}
            >
                {children}
            </main>
        </div>
    );
}
