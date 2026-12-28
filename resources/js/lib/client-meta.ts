import type { Component } from 'vue';
import { Building2, User, Briefcase, Phone, Mail, MessageCircle, Globe, MapPin, Send } from 'lucide-vue-next';
import type { ClientType, ClientUserRole } from '@/types';

export interface ClientTypeMeta {
    label: string;
    icon: Component;
    badge: string;
}

export interface ClientRoleMeta {
    label: string;
    badge: string;
}

/** Полная карта по ClientType — добавишь кейс в enum, TS потребует запись здесь */
export const CLIENT_TYPE_META: Record<ClientType, ClientTypeMeta> = {
    legal: { label: 'Организация', icon: Building2, badge: 'bg-blue-500/10 text-blue-400 border-blue-500/20' },
    individual: { label: 'Физлицо', icon: User, badge: 'bg-violet-500/10 text-violet-400 border-violet-500/20' },
    employee: { label: 'Сотрудник', icon: Briefcase, badge: 'bg-teal-500/10 text-teal-400 border-teal-500/20' },
};

export const CLIENT_ROLE_META: Record<ClientUserRole, ClientRoleMeta> = {
    creator: { label: 'Создатель', badge: 'bg-zinc-700/50 text-zinc-300 border-zinc-600' },
    owner: { label: 'Владелец', badge: 'bg-amber-500/10 text-amber-400 border-amber-500/20' },
    observer: { label: 'Наблюдатель', badge: 'bg-zinc-800 text-zinc-400 border-zinc-700' },
};

const CONTACT_ICONS: Record<string, Component> = {
    phone: Phone, email: Mail, whatsapp: MessageCircle, telegram: Send, website: Globe, address: MapPin,
};

export const clientTypeMeta = (type?: ClientType | null): ClientTypeMeta =>
    CLIENT_TYPE_META[type ?? 'individual'] ?? CLIENT_TYPE_META.individual;

export const clientRoleMeta = (role?: ClientUserRole | null): ClientRoleMeta =>
    CLIENT_ROLE_META[role ?? 'observer'] ?? CLIENT_ROLE_META.observer;

export const contactIcon = (type: string): Component => CONTACT_ICONS[type] ?? MessageCircle;
