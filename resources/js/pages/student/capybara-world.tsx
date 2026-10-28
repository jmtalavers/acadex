import { Head, useForm } from '@inertiajs/react';
import { Armchair, Hand, Heart, ShieldCheck, Sparkles } from 'lucide-react';
import { type CSSProperties, type KeyboardEvent, type MouseEvent, useEffect, useRef, useState } from 'react';
import { CapybaraSprite } from '@/components/capybara-sprite';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { createCapybaraEcho } from '@/lib/capybara-echo';
import DashboardLayout from '@/layouts/dashboard-layout';

type Motion = 'idle' | 'walk' | 'pet' | 'wave' | 'sit' | 'cheer';
type Direction = 'up' | 'right' | 'down' | 'left';
type CharacterStyle = 'male' | 'female' | 'neutral';
type Avatar = { id: number; name: string; level: number; appearance: { key: string; name: string }; unlocks: string[]; characterStyle: CharacterStyle; isOwn: boolean };
type PresenceMember = { petId?: number; isVisible?: boolean; name?: string; level?: number; appearance?: Avatar['appearance']; unlocks?: string[]; characterStyle?: CharacterStyle };
type Growth = { id: number; xp: number; activity: string; level: number; leveledUp: boolean; date: string | null };
type Position = { x: number; y: number };
type WorldAction = { petId: number; action: Motion; x?: number; y?: number };

async function sendWorldAction(action: Motion, position?: Position) {
    const xsrf = document.cookie
        .split('; ')
        .find((cookie) => cookie.startsWith('XSRF-TOKEN='))
        ?.slice('XSRF-TOKEN='.length);
    const headers = new Headers({ Accept: 'application/json', 'Content-Type': 'application/json' });
    if (xsrf) headers.set('X-XSRF-TOKEN', decodeURIComponent(xsrf));

    try {
        await fetch('/student/capybara-world/actions', {
            method: 'POST',
            credentials: 'same-origin',
            headers,
            body: JSON.stringify({ action, ...(position ?? {}) }),
        });
    } catch {
        // The local animation remains responsive if the live connection is unavailable.
    }
}

const unlockLabels: Record<string, string> = {
    cozy_scarf: 'Cozy scarf',
    leaf_crown: 'Leaf crown',
    explorer_hat: 'Explorer hat',
    trail_backpack: 'Trail backpack',
    warm_glow: 'Warm glow',
    legendary_cape: 'Legendary cape',
    star_trail: 'Star trail',
};
const stageExamples = [
    { key: 'baby', range: '1–5', name: 'Baby Capybara' },
    { key: 'baby_accessories', range: '6–10', name: 'Blue Bandana' },
    { key: 'young', range: '11–20', name: 'Young Capybara' },
    { key: 'explorer', range: '21–30', name: 'Explorer Capybara' },
    { key: 'adult', range: '31–49', name: 'Scholar Capybara' },
    { key: 'legendary', range: '50+', name: 'Legendary Capybara' },
];
function spawnPosition(index: number, total: number): Position {
    const columns = Math.min(7, Math.max(1, total));
    const rows = Math.ceil(total / columns);
    const row = Math.floor(index / columns);
    const itemsInRow = Math.min(columns, total - row * columns);
    const column = index - row * columns + (columns - itemsInRow) / 2;

    return {
        x: columns === 1 ? 50 : 8 + (column / (columns - 1)) * 84,
        y: rows === 1 ? 56 : 36 + (row / (rows - 1)) * 40,
    };
}

function clampWorldPosition(position: Position, width: number, height: number): Position {
    const xMargin = Math.min(50, (52 / Math.max(1, width)) * 100);
    const yMaximum = Math.max(36, 100 - (104 / Math.max(1, height)) * 100);

    return {
        x: Math.max(xMargin, Math.min(100 - xMargin, position.x)),
        y: Math.max(36, Math.min(yMaximum, position.y)),
    };
}

function directionFromDelta(dx: number, dy: number): Direction {
    if (Math.abs(dx) >= Math.abs(dy)) return dx < 0 ? 'left' : 'right';

    return dy < 0 ? 'up' : 'down';
}

function vectorForDirection(direction: Direction): Position {
    return {
        x: direction === 'left' ? -1 : direction === 'right' ? 1 : 0,
        y: direction === 'up' ? -1 : direction === 'down' ? 1 : 0,
    };
}

function avatarFromPresence(member: PresenceMember): Avatar | null {
    if (member.isVisible !== true || typeof member.petId !== 'number' || typeof member.level !== 'number' || !member.appearance) return null;

    return {
        id: member.petId,
        name: member.name ?? 'Capybara',
        level: member.level,
        appearance: member.appearance,
        unlocks: member.unlocks ?? [],
        characterStyle: member.characterStyle ?? 'neutral',
        isOwn: false,
    };
}

function onlineAvatarsFromPresence(members: PresenceMember[], ownPetId: number): Avatar[] {
    return members
        .map(avatarFromPresence)
        .filter((avatar): avatar is Avatar => avatar !== null && avatar.id !== ownPetId);
}

function Capybara({ avatar, motion, direction, selected, onClick }: { avatar: Avatar; motion: Motion; direction: Direction; selected: boolean; onClick: () => void }) {
    const motionClass = motion === 'idle' ? 'capy-idle' : motion === 'wave' ? 'capy-wave' : motion === 'sit' ? 'capy-sit' : motion === 'cheer' ? 'capy-cheer' : motion === 'pet' ? 'capy-pet' : '';

    return (
        <button
            type="button"
            onClick={(event) => { event.stopPropagation(); onClick(); }}
            aria-label={avatar.name + ', level ' + avatar.level + (selected ? ', selected' : '')}
            aria-pressed={selected}
            className={'group relative flex w-20 -translate-x-1/2 flex-col items-center text-center transition-transform sm:w-24 ' + (selected ? 'z-30 scale-105' : 'z-20 hover:scale-105')}
        >
            <span className={'relative block size-16 sm:size-[4.5rem] ' + motionClass}>
                <CapybaraSprite stage={avatar.appearance.key} size="lg" gender={avatar.characterStyle} motion={motion} direction={direction} fit className="drop-shadow-[0_8px_5px_rgba(52,40,23,0.22)]" />
            </span>
            <span className={'relative z-10 -mt-1 flex max-w-full flex-col items-center rounded-lg border bg-white/95 px-2 py-0.5 shadow-md backdrop-blur-sm ' + (avatar.isOwn ? 'border-amber-300' : 'border-white/85')}>
                <span className="max-w-20 truncate text-[10px] font-bold text-slate-800">{avatar.name}</span>
                <span className="text-[9px] font-semibold text-slate-600">Lv. {avatar.level}</span>
            </span>
        </button>
    );
}
export default function CapybaraWorld({ me, recentGrowth }: {
    me: { petId: number; name: string; characterStyle: CharacterStyle; level: number; totalXp: number; xpInLevel: number; xpForNextLevel: number; appearance: { key: string; name: string }; unlocks: string[]; isVisible: boolean; showDisplayName: boolean };
    recentGrowth: Growth[];
}) {
    const ownAvatar: Avatar = { id: me.petId, name: me.name, characterStyle: me.characterStyle, level: me.level, appearance: me.appearance, unlocks: me.unlocks, isOwn: true };
    const [onlineAvatars, setOnlineAvatars] = useState<Avatar[]>([]);
    const renderedAvatars = [ownAvatar, ...onlineAvatars.filter((avatar) => avatar.id !== me.petId)];
    const initialIndex = Math.max(0, renderedAvatars.findIndex((avatar) => avatar.id === me.petId));
    const worldSizeRef = useRef({ width: 1280, height: 720 });
    const spawnPositions = Object.fromEntries(renderedAvatars.map((avatar, index) => [avatar.id, clampWorldPosition(spawnPosition(index, renderedAvatars.length), worldSizeRef.current.width, worldSizeRef.current.height)])) as Record<number, Position>;
    const [position, setPosition] = useState<Position>(() => clampWorldPosition(spawnPosition(initialIndex, Math.max(1, renderedAvatars.length)), worldSizeRef.current.width, worldSizeRef.current.height));
    const positionRef = useRef<Position>(position);
    const worldRef = useRef<HTMLDivElement>(null);
    const moveTargetRef = useRef<Position | null>(null);
    const keysRef = useRef<Record<string, Direction>>({});
    const idleUntilRef = useRef(0);
    const [remotePositions, setRemotePositions] = useState<Record<number, Position>>({});
    const remotePositionsRef = useRef<Record<number, Position>>(spawnPositions);
    const [selectedId, setSelectedId] = useState(me.petId);
    const [motions, setMotions] = useState<Record<number, Motion>>({ [me.petId]: 'walk' });
    const [directions, setDirections] = useState<Record<number, Direction>>({ [me.petId]: me.petId % 2 === 0 ? 'left' : 'right' });
    const [liveStatus, setLiveStatus] = useState<'connecting' | 'connected' | 'offline'>('connecting');
    const [presenceVersion, setPresenceVersion] = useState(0);
    const timers = useRef<Record<number, ReturnType<typeof setTimeout>>>({});
    const ownMotion = useRef<Motion>('walk');
    const wanderDirection = useRef<Position>({ x: me.petId % 2 === 0 ? -1 : 1, y: 0 });
    const lastWalkBroadcast = useRef(0);
    const preferences = useForm({ is_visible: me.isVisible, show_display_name: me.showDisplayName });
    const selectedAvatar = renderedAvatars.find((avatar) => avatar.id === selectedId) ?? ownAvatar;
    const progress = Math.max(0, Math.min(100, me.xpForNextLevel ? (me.xpInLevel / me.xpForNextLevel) * 100 : 0));
    const unlocked = me.unlocks.map((key) => unlockLabels[key]).filter(Boolean);
    const profileUnlocked = selectedAvatar.isOwn ? unlocked : selectedAvatar.unlocks.map((key) => unlockLabels[key]).filter(Boolean);

    useEffect(() => {
        const world = worldRef.current;
        if (!world) return;

        const observer = new ResizeObserver(([entry]) => {
            const size = { width: entry.contentRect.width, height: entry.contentRect.height };
            worldSizeRef.current = size;
            if (moveTargetRef.current) moveTargetRef.current = clampWorldPosition(moveTargetRef.current, size.width, size.height);
            const safePosition = clampWorldPosition(positionRef.current, size.width, size.height);
            if (safePosition.x !== positionRef.current.x || safePosition.y !== positionRef.current.y) {
                positionRef.current = safePosition;
                setPosition(safePosition);
            }
            const safeRemotePositions = Object.fromEntries(Object.entries(remotePositionsRef.current).map(([id, point]) => [id, clampWorldPosition(point, size.width, size.height)])) as Record<number, Position>;
            remotePositionsRef.current = safeRemotePositions;
            setRemotePositions(safeRemotePositions);
        });
        observer.observe(world);

        return () => observer.disconnect();
    }, []);

    useEffect(() => {
        const echo = createCapybaraEcho();
        if (!echo) {
            setLiveStatus('offline');
            setOnlineAvatars([]);
            return;
        }

        const channel = echo.join('capybara-world');
        channel.here((members: PresenceMember[]) => {
            setOnlineAvatars(onlineAvatarsFromPresence(members, me.petId));
            setLiveStatus('connected');
        });
        channel.joining((member: PresenceMember) => {
            const avatar = avatarFromPresence(member);
            if (!avatar || avatar.id === me.petId) return;

            setOnlineAvatars((current) => current.some((item) => item.id === avatar.id)
                ? current.map((item) => item.id === avatar.id ? avatar : item)
                : [...current, avatar]);
        });
        channel.leaving((member: PresenceMember) => {
            const petId = member.petId;
            if (typeof petId !== 'number') return;

            setOnlineAvatars((current) => current.filter((avatar) => avatar.id !== petId));
            setRemotePositions((current) => { const next = { ...current }; delete next[petId]; return next; });
            delete remotePositionsRef.current[petId];
            setDirections((current) => { const next = { ...current }; delete next[petId]; return next; });
            setMotions((current) => { const next = { ...current }; delete next[petId]; return next; });
            clearTimeout(timers.current[petId]);
        });
        channel.error(() => {
            setLiveStatus('offline');
            setOnlineAvatars([]);
        });
        channel.listen('.capybara.world.action', (payload: WorldAction) => {
            if (payload.petId === me.petId) return;

            if ((payload.action === 'walk' || payload.action === 'idle') && typeof payload.x === 'number' && typeof payload.y === 'number') {
                const nextPosition = clampWorldPosition({ x: payload.x, y: payload.y }, worldSizeRef.current.width, worldSizeRef.current.height);
                const previousPosition = remotePositionsRef.current[payload.petId] ?? nextPosition;
                remotePositionsRef.current[payload.petId] = nextPosition;
                setRemotePositions((current) => ({ ...current, [payload.petId]: nextPosition }));
                const direction = directionFromDelta(nextPosition.x - previousPosition.x, nextPosition.y - previousPosition.y);
                setDirections((current) => current[payload.petId] === direction ? current : { ...current, [payload.petId]: direction });
            }

            setMotions((current) => ({ ...current, [payload.petId]: payload.action }));
            clearTimeout(timers.current[payload.petId]);
            if (['pet', 'wave', 'sit', 'cheer'].includes(payload.action)) {
                timers.current[payload.petId] = setTimeout(() => {
                    setMotions((current) => ({ ...current, [payload.petId]: 'walk' }));
                }, 2400);
            }
        });

        return () => {
            echo.leave('capybara-world');
            echo.disconnect();
        };
    }, [me.petId, presenceVersion]);

    useEffect(() => {
        const interval = window.setInterval(() => {
            if (ownMotion.current !== 'walk' && ownMotion.current !== 'idle') return;
            const now = Date.now();
            if (ownMotion.current === 'idle' && now < idleUntilRef.current) return;

            const current = positionRef.current;
            const { width, height } = worldSizeRef.current;
            const xMargin = Math.min(50, (52 / Math.max(1, width)) * 100);
            const yMaximum = Math.max(36, 100 - (104 / Math.max(1, height)) * 100);
            const stepPixels = 72 * 0.05;
            const pressedDirections = Object.values(keysRef.current);
            const pressedX = Number(pressedDirections.includes('right')) - Number(pressedDirections.includes('left'));
            const pressedY = Number(pressedDirections.includes('down')) - Number(pressedDirections.includes('up'));
            const target = moveTargetRef.current;
            let next: Position;
            let direction: Direction;
            let arrived = false;

            if (pressedX || pressedY) {
                const length = Math.hypot(pressedX, pressedY);
                const dx = (pressedX / length) * stepPixels;
                const dy = (pressedY / length) * stepPixels;
                next = {
                    x: Math.max(xMargin, Math.min(100 - xMargin, current.x + (dx / width) * 100)),
                    y: Math.max(36, Math.min(yMaximum, current.y + (dy / height) * 100)),
                };
                direction = directionFromDelta(dx, dy);
                moveTargetRef.current = null;
                ownMotion.current = 'walk';
                setMotions((motions) => motions[me.petId] === 'walk' ? motions : { ...motions, [me.petId]: 'walk' });
            } else if (target) {
                const dx = ((target.x - current.x) / 100) * width;
                const dy = ((target.y - current.y) / 100) * height;
                const distance = Math.hypot(dx, dy);
                direction = directionFromDelta(dx, dy);
                if (distance <= stepPixels) {
                    next = target;
                    moveTargetRef.current = null;
                    ownMotion.current = 'idle';
                    idleUntilRef.current = now + 1200;
                    setMotions((motions) => motions[me.petId] === 'idle' ? motions : { ...motions, [me.petId]: 'idle' });
                    arrived = true;
                } else {
                    next = {
                        x: current.x + (dx / distance) * (stepPixels / width) * 100,
                        y: current.y + (dy / distance) * (stepPixels / height) * 100,
                    };
                    ownMotion.current = 'walk';
                    setMotions((motions) => motions[me.petId] === 'walk' ? motions : { ...motions, [me.petId]: 'walk' });
                }
            } else {
                const dx = wanderDirection.current.x * stepPixels;
                const dy = wanderDirection.current.y * stepPixels;
                let x = current.x + (dx / width) * 100;
                let y = current.y + (dy / height) * 100;

                if (x < xMargin || x > 100 - xMargin) {
                    wanderDirection.current.x *= -1;
                    x = current.x - (dx / width) * 100;
                }
                if (y < 36 || y > yMaximum) {
                    wanderDirection.current.y *= -1;
                    y = current.y - (dy / height) * 100;
                }
                next = { x, y };
                direction = directionFromDelta(x - current.x, y - current.y);
                if (Math.random() < 0.0075) {
                    const vertical = Math.random() < 0.5;
                    const sign = Math.random() < 0.5 ? -1 : 1;
                    wanderDirection.current = vertical ? { x: 0, y: sign } : { x: sign, y: 0 };
                }
                ownMotion.current = 'walk';
                setMotions((motions) => motions[me.petId] === 'walk' ? motions : { ...motions, [me.petId]: 'walk' });
            }

            next = clampWorldPosition(next, width, height);
            positionRef.current = next;
            setPosition(next);
            setDirections((current) => current[me.petId] === direction ? current : { ...current, [me.petId]: direction });

            if (arrived && preferences.data.is_visible) {
                lastWalkBroadcast.current = now;
                void sendWorldAction('idle', next);
            } else if (preferences.data.is_visible && now - lastWalkBroadcast.current >= 800) {
                lastWalkBroadcast.current = now;
                void sendWorldAction('walk', next);
            }
        }, 50);

        return () => window.clearInterval(interval);
    }, [me.petId, preferences.data.is_visible]);

    function perform(motion: Exclude<Motion, 'idle' | 'walk'>) {
        moveTargetRef.current = null;
        keysRef.current = {};
        ownMotion.current = motion;
        setMotions((current) => ({ ...current, [me.petId]: motion }));
        clearTimeout(timers.current[me.petId]);
        timers.current[me.petId] = setTimeout(() => {
            ownMotion.current = 'walk';
            setMotions((current) => ({ ...current, [me.petId]: 'walk' }));
        }, 2200);
        if (preferences.data.is_visible) void sendWorldAction(motion);
    }

    function onKeyDown(event: KeyboardEvent<HTMLDivElement>) {
        if ((event.target as HTMLElement).closest('button, [data-world-overlay]')) return;
        const moves: Record<string, Direction> = { ArrowUp: 'up', ArrowDown: 'down', ArrowLeft: 'left', ArrowRight: 'right', w: 'up', s: 'down', a: 'left', d: 'right' };
        const key = event.key.length === 1 ? event.key.toLowerCase() : event.key;
        const direction = moves[key];
        if (!direction) return;

        event.preventDefault();
        keysRef.current[key] = direction;
        moveTargetRef.current = null;
        idleUntilRef.current = 0;
        wanderDirection.current = vectorForDirection(direction);
        ownMotion.current = 'walk';
        setMotions((current) => current[me.petId] === 'walk' ? current : { ...current, [me.petId]: 'walk' });
    }

    function onKeyUp(event: KeyboardEvent<HTMLDivElement>) {
        if ((event.target as HTMLElement).closest('button, [data-world-overlay]')) return;
        const moves: Record<string, Direction> = { ArrowUp: 'up', ArrowDown: 'down', ArrowLeft: 'left', ArrowRight: 'right', w: 'up', s: 'down', a: 'left', d: 'right' };
        const key = event.key.length === 1 ? event.key.toLowerCase() : event.key;
        const direction = moves[key];
        if (!direction) return;

        event.preventDefault();
        delete keysRef.current[key];
        if (Object.keys(keysRef.current).length === 0 && ownMotion.current === 'walk' && !moveTargetRef.current) {
            ownMotion.current = 'idle';
            idleUntilRef.current = Date.now() + 500;
            setMotions((current) => current[me.petId] === 'idle' ? current : { ...current, [me.petId]: 'idle' });
            if (preferences.data.is_visible) void sendWorldAction('idle', positionRef.current);
        }
    }

    function moveToScenePoint(event: MouseEvent<HTMLDivElement>) {
        if ((event.target as HTMLElement).closest('button, [data-world-overlay]')) return;
        const bounds = event.currentTarget.getBoundingClientRect();
        const next = clampWorldPosition({ x: ((event.clientX - bounds.left) / bounds.width) * 100, y: ((event.clientY - bounds.top) / bounds.height) * 100 }, bounds.width, bounds.height);
        const direction = directionFromDelta((next.x - positionRef.current.x) * worldSizeRef.current.width, (next.y - positionRef.current.y) * worldSizeRef.current.height);
        moveTargetRef.current = next;
        keysRef.current = {};
        idleUntilRef.current = 0;
        wanderDirection.current = vectorForDirection(direction);
        ownMotion.current = 'walk';
        setDirections((current) => current[me.petId] === direction ? current : { ...current, [me.petId]: direction });
        setMotions((current) => ({ ...current, [me.petId]: 'walk' }));
    }

    return (
        <DashboardLayout fullBleed breadcrumbs={[{ title: 'Student Portal', href: '/student' }, { title: 'Capybara World', href: '/student/capybara-world' }]}>
            <Head title="Capybara World" />
            <div className="w-full">
                <div ref={worldRef} role="application" aria-label="Capybara World playground. Your capybara wanders around the plaza. Hold arrow or WASD keys, or tap a destination to walk." tabIndex={0} onKeyDown={onKeyDown} onKeyUp={onKeyUp} onBlur={() => { keysRef.current = {}; }} onClick={moveToScenePoint} className="relative isolate h-[calc(100dvh-4rem)] min-h-[420px] w-full overflow-hidden border-y-2 border-white shadow-xl outline-none ring-emerald-300 focus-visible:ring-4">
                    <div className="absolute inset-0 bg-cover bg-center" style={{ backgroundImage: "url('/images/capybara-world/campus-plaza.png')" }} />
                    <div className="absolute inset-0 bg-gradient-to-b from-slate-950/5 via-transparent to-slate-950/15" />
                <style>{`@keyframes capybaraSpriteWalk { from { background-position-x: 0% } to { background-position-x: 133.3333% } }
@keyframes capyBob { 0%,100% { transform: translateY(0) } 50% { transform: translateY(-4px) } }
@keyframes capyWaveMotion { 0%,100% { transform: rotate(-4deg) translateY(0) } 50% { transform: rotate(4deg) translateY(-1px) } }
@keyframes capySitMotion { 0% { transform: translateY(-5px) scaleY(1.04) } 65% { transform: translateY(2px) scaleY(.96) } 100% { transform: translateY(0) scaleY(1) } }
@keyframes capyCheerMotion { 0%,100% { transform: translateY(0) scale(1) } 45% { transform: translateY(-5px) scale(1.03) } }
@keyframes capyPetMotion { 0%,100% { transform: translateY(0) rotate(0) } 35%,65% { transform: translateY(2px) rotate(-2deg) } }
.capy-idle { animation: capyBob 2.7s ease-in-out infinite; }
.capy-wave { animation: capyWaveMotion 850ms ease-in-out infinite; transform-origin: bottom center; }
.capy-sit { animation: capySitMotion 420ms cubic-bezier(.2,.8,.2,1) 1 forwards; transform-origin: bottom center; }
.capy-cheer { animation: capyCheerMotion 700ms ease-in-out 3; transform-origin: bottom center; }
.capy-pet { animation: capyPetMotion 760ms ease-in-out 3; transform-origin: bottom center; }
@media (prefers-reduced-motion: reduce) { .capy-idle,.capy-wave,.capy-sit,.capy-cheer,.capy-pet { animation: none; } }`}</style>

                    <div data-world-overlay className="absolute left-3 top-3 z-40 w-[min(88%,320px)] rounded-2xl border border-white/80 bg-white/95 p-3 shadow-xl backdrop-blur-md sm:left-5 sm:top-5 sm:p-4">
                        <div className="flex items-center gap-3">
                            <div className="flex size-16 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-sky-50"><CapybaraSprite stage={me.appearance.key} gender={me.characterStyle} size="md" fit /></div>
                            <div className="min-w-0 flex-1">
                                <p className="truncate font-bold text-slate-900">{me.name}</p>
                                <p className="text-xs font-semibold text-slate-600">Level {me.level} · {me.appearance.name}</p>
                                <div className="mt-2 h-2 overflow-hidden rounded-full bg-slate-200"><div className="h-full rounded-full bg-sky-500 transition-[width]" style={{ width: progress + '%' }} /></div>
                                <p className="mt-1 text-right text-[10px] font-medium text-slate-500">{me.xpInLevel.toLocaleString()} / {me.xpForNextLevel.toLocaleString()} XP</p>
                            </div>
                        </div>
                        <div className="mt-3 flex items-center justify-between border-t pt-2 text-[10px] font-semibold text-slate-600">
                            <span>{onlineAvatars.length + Number(preferences.data.is_visible)} online in plaza</span>
                            <span className="flex items-center gap-1.5"><span className={'size-2 rounded-full ' + (liveStatus === 'connected' ? 'bg-emerald-500' : liveStatus === 'connecting' ? 'animate-pulse bg-amber-500' : 'bg-slate-400')} />{liveStatus === 'connected' ? 'Live' : liveStatus === 'connecting' ? 'Connecting' : 'Offline'}</span>
                        </div>
                    </div>

                    <div data-world-overlay className="absolute right-3 top-3 z-40 w-44 rounded-2xl border border-white/80 bg-slate-900/85 p-2.5 text-white shadow-xl backdrop-blur-md sm:right-5 sm:top-5 sm:w-52">
                        <div className="mb-2 flex items-center justify-between"><p className="text-xs font-bold">Campus Plaza</p><span className="text-[9px] text-white/75">Map</span></div>
                        <div aria-label="Map of visible capybaras in Campus Plaza" className="relative aspect-[2/1] overflow-hidden rounded-xl border border-white/20 bg-[radial-gradient(ellipse_at_50%_50%,#bae6a8_0%,#8cc77e_55%,#699a65_100%)]">
                            <span className="absolute left-[47%] top-[35%] size-5 rounded-full border-2 border-sky-200 bg-sky-500/50" />
                            <span className="absolute left-[9%] top-[63%] h-2 w-[82%] rotate-[-12deg] rounded-full bg-amber-100/70" />
                            {renderedAvatars.map((avatar) => {
                                const point = avatar.isOwn ? position : remotePositions[avatar.id] ?? spawnPositions[avatar.id];
                                return <span key={avatar.id} aria-hidden="true" className={'absolute size-2 -translate-x-1/2 -translate-y-1/2 rounded-full border border-white shadow-sm ' + (avatar.isOwn ? 'bg-sky-600' : 'bg-rose-500')} style={{ left: point.x + '%', top: point.y + '%' }} />;
                            })}
                        </div>
                    </div>

                    {recentGrowth.length > 0 && <div data-world-overlay className="absolute left-1/2 top-36 z-40 flex w-max max-w-[40%] -translate-x-1/2 flex-col items-center gap-2 sm:top-7">
                        {recentGrowth.slice(0, 2).map((growth) => <div key={growth.id} className="animate-bounce rounded-full border border-amber-100 bg-amber-50/95 px-4 py-2 text-center text-xs font-bold text-amber-950 shadow-lg" style={{ animationDuration: '2.4s' }}>
                            {growth.leveledUp ? 'Level ' + growth.level + '!' : growth.xp > 0 ? '+' + growth.xp + ' XP' : 'XP corrected'}<span className="block max-w-44 truncate font-medium">{growth.activity}</span>
                        </div>)}
                    </div>}

                    {renderedAvatars.map((avatar) => {
                        const location = avatar.isOwn ? position : remotePositions[avatar.id] ?? spawnPositions[avatar.id];
                        const style: CSSProperties = { left: location.x + '%', top: location.y + '%' };
                        return <div key={avatar.id} className={'absolute z-20 transition-all ease-linear ' + (avatar.isOwn ? 'duration-50' : 'duration-800')} style={style}><Capybara avatar={avatar} motion={motions[avatar.id] ?? 'idle'} direction={directions[avatar.id] ?? 'right'} selected={selectedId === avatar.id} onClick={() => setSelectedId(avatar.id)} /></div>;
                    })}

                    <div data-world-overlay className="absolute bottom-3 left-1/2 z-40 flex w-[calc(100%-1.5rem)] -translate-x-1/2 items-center justify-center gap-1 rounded-2xl border border-white/80 bg-white/95 p-2 shadow-xl backdrop-blur-md sm:bottom-5 sm:w-auto sm:gap-2 sm:px-4">
                        <Button type="button" variant="ghost" className="h-12 min-w-14 flex-col gap-0.5 px-2 text-[10px] sm:min-w-16" onClick={() => perform('pet')}><Heart className="size-5 text-rose-500" />Pet</Button>
                        <Button type="button" variant="ghost" className="h-12 min-w-14 flex-col gap-0.5 px-2 text-[10px] sm:min-w-16" onClick={() => perform('wave')}><Hand className="size-5 text-amber-500" />Wave</Button>
                        <Button type="button" variant="ghost" className="h-12 min-w-14 flex-col gap-0.5 px-2 text-[10px] sm:min-w-16" onClick={() => perform('sit')}><Armchair className="size-5 text-sky-600" />Sit</Button>
                        <Button type="button" variant="ghost" className="h-12 min-w-14 flex-col gap-0.5 px-2 text-[10px] sm:min-w-16" onClick={() => perform('cheer')}><Sparkles className="size-5 text-amber-500" />Cheer</Button>
                    </div>
                    <div className="absolute bottom-20 left-4 z-10 hidden rounded-full bg-white/85 px-3 py-1 text-[10px] font-medium text-slate-700 shadow md:block">Hold an arrow or tap a destination to walk</div>
                </div>

                <div className="mx-auto grid max-w-7xl gap-4 p-4 xl:grid-cols-[.8fr_1.2fr]">
                    <Card className="overflow-hidden border-sky-100 bg-white shadow-sm"><CardContent className="p-4 sm:p-5">
                        <div className="flex items-center gap-4"><div className="flex size-28 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-b from-sky-100 to-emerald-50"><CapybaraSprite stage={selectedAvatar.appearance.key} gender={selectedAvatar.characterStyle} size="lg" fit /></div><div className="min-w-0 flex-1">
                            <p className="truncate text-sm text-slate-500">{selectedAvatar.name}'s capybara</p><h2 className="text-xl font-bold text-slate-900">Level {selectedAvatar.level}</h2><p className="mt-0.5 inline-flex rounded-full bg-sky-100 px-2 py-0.5 text-xs font-semibold text-sky-900">{selectedAvatar.appearance.name}</p>
                            {selectedAvatar.isOwn ? <dl className="mt-3 grid grid-cols-2 gap-2 text-xs"><div><dt className="text-slate-500">Total XP</dt><dd className="font-bold text-slate-800">{me.totalXp.toLocaleString()}</dd></div><div><dt className="text-slate-500">Next level</dt><dd className="font-bold text-slate-800">{(me.totalXp + me.xpForNextLevel - me.xpInLevel).toLocaleString()} XP</dd></div></dl> : <p className="mt-3 text-xs font-medium text-slate-600">Acadex student · Level {selectedAvatar.level}</p>}
                        </div></div>
                        {selectedAvatar.isOwn && <div className="mt-4 h-2 overflow-hidden rounded-full bg-slate-100"><div className="h-full rounded-full bg-sky-500" style={{ width: progress + '%' }} /></div>}
                        {profileUnlocked.length > 0 && <p className="mt-3 text-xs text-slate-600">Unlocked: {profileUnlocked.join(', ')}</p>}
                        {selectedAvatar.isOwn && <p className="mt-3 flex items-center gap-1.5 text-xs text-slate-500"><ShieldCheck className="size-3.5 text-emerald-700" />Only teacher awards grow XP. Playground actions are for fun.</p>}
                    </CardContent></Card>

                    <Card className="border-sky-100 bg-gradient-to-br from-sky-50 to-white shadow-sm"><CardContent className="p-4 sm:p-5">
                        <div className="flex flex-wrap items-start justify-between gap-2"><div><h2 className="text-lg font-bold text-slate-900">Capybara evolution</h2><p className="text-xs text-slate-600">Keep earning teacher-awarded XP to discover every look.</p></div><span className="rounded-full bg-white px-3 py-1 text-xs font-semibold text-slate-600 shadow-sm">Selected: Level {selectedAvatar.level}</span></div>
                        {(['male', 'female'] as const).map((gender) => <div key={gender} className="mt-3 rounded-xl border border-sky-100 bg-white/75 p-2">
                            <p className="mb-1 px-1 text-[10px] font-bold uppercase tracking-wide text-slate-600">{gender} capybara progression</p>
                            <div className="grid grid-cols-3 gap-1 sm:grid-cols-6 sm:gap-2">
                                {stageExamples.map((stage) => <div key={stage.key} className={'flex min-w-0 flex-col items-center rounded-lg border p-1 text-center sm:p-2 ' + (selectedAvatar.appearance.key === stage.key && selectedAvatar.characterStyle === gender ? 'border-sky-300 bg-sky-50 shadow-sm' : 'border-transparent bg-white/60')}>
                                    <CapybaraSprite stage={stage.key} gender={gender} size="sm" preview className="size-12 sm:size-14" />
                                    <p className="text-[9px] font-bold text-slate-800">Lv. {stage.range}</p>
                                    <p className="max-w-full truncate text-[8px] text-slate-500">{stage.name}</p>
                                </div>)}
                            </div>
                        </div>)}
                    </CardContent></Card>
                </div>

                <details className="mx-auto mb-6 max-w-7xl rounded-xl border bg-card p-4"><summary className="cursor-pointer select-none font-medium">Playground privacy</summary>
                    <form className="mt-4 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between" onSubmit={(event) => { event.preventDefault(); preferences.patch('/student/capybara-world/preferences', { preserveScroll: true, onSuccess: () => setPresenceVersion((version) => version + 1) }); }}>
                        <div className="space-y-3"><label className="flex items-center gap-2 text-sm"><Checkbox checked={preferences.data.is_visible} onCheckedChange={(checked) => preferences.setData('is_visible', checked === true)} /> Show my capybara in the shared garden</label><label className="flex items-center gap-2 text-sm"><Checkbox checked={preferences.data.show_display_name} onCheckedChange={(checked) => preferences.setData('show_display_name', checked === true)} /> Show my name above it</label>{preferences.errors.is_visible && <p className="text-sm text-destructive">{preferences.errors.is_visible}</p>}</div>
                        <Button type="submit" variant="outline" disabled={preferences.processing}>{preferences.processing ? 'Saving...' : 'Save privacy settings'}</Button>
                    </form>
                </details>
                <p className="mb-6 text-center text-xs text-muted-foreground">Emotes and walks are shared live with students who are in the garden. Only teacher awards increase XP.</p>
            </div>
        </DashboardLayout>
    );
}
