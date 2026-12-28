import type { Component } from 'vue';
import {
    FileText, FileSpreadsheet, FileVideo, FileAudio, FileArchive,
    File as FileIcon, Image as ImageIcon,
} from 'lucide-vue-next';
import type { ClientAttachment } from '@/types';

export interface FileKind {
    icon: Component;
    cls: string;
}

export const attachmentKind = (a: Pick<ClientAttachment, 'mime' | 'name'>): FileKind => {
    const m = a.mime ?? '';
    const ext = a.name.split('.').pop()?.toLowerCase() ?? '';

    if (m.startsWith('image/')) return { icon: ImageIcon, cls: 'text-green-400' };
    if (m.startsWith('video/')) return { icon: FileVideo, cls: 'text-fuchsia-400' };
    if (m.startsWith('audio/')) return { icon: FileAudio, cls: 'text-cyan-400' };
    if (m === 'application/pdf' || ext === 'pdf') return { icon: FileText, cls: 'text-red-400' };
    if (['xls', 'xlsx', 'csv'].includes(ext)) return { icon: FileSpreadsheet, cls: 'text-emerald-400' };
    if (['doc', 'docx', 'txt'].includes(ext)) return { icon: FileText, cls: 'text-blue-400' };
    if (['zip', 'rar'].includes(ext)) return { icon: FileArchive, cls: 'text-amber-400' };
    return { icon: FileIcon, cls: 'text-zinc-400' };
};
