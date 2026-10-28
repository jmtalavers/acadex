const stages = ['baby', 'baby_accessories', 'young', 'explorer', 'adult', 'legendary'];
// The progression atlas illustrations cross grid boundaries; coordinates below are [left, top, right, bottom) pixel bounds.
const previewFrames: Record<'male' | 'female', [number, number, number, number][]> = {
    male: [
        [41, 87, 352, 366], [381, 70, 692, 367], [712, 60, 1061, 371],
        [17, 399, 351, 716], [367, 378, 697, 716], [697, 383, 1081, 715],
    ],
    female: [
        [33, 742, 337, 1049], [380, 731, 698, 1048], [737, 725, 1061, 1053],
        [13, 1060, 347, 1404], [364, 1048, 690, 1404], [702, 1053, 1077, 1407],
    ],
};

const sizes = {
    sm: 'size-10 sm:size-12',
    md: 'size-20 sm:size-24',
    lg: 'size-28 sm:size-32',
} as const;

type Gender = 'male' | 'female' | 'neutral';
type Motion = 'idle' | 'walk' | 'pet' | 'wave' | 'sit' | 'cheer';
type Direction = 'up' | 'right' | 'down' | 'left';
const actionPoses: Partial<Record<Motion, number>> = { wave: 0, sit: 1, cheer: 2, pet: 3 };

export function CapybaraSprite({
    stage,
    size = 'md',
    gender = 'neutral',
    motion = 'idle',
    direction = 'right',
    preview = false,
    fit = false,
    className = '',
}: {
    stage: string;
    size?: keyof typeof sizes;
    gender?: Gender;
    motion?: Motion;
    direction?: Direction;
    preview?: boolean;
    fit?: boolean;
    className?: string;
}) {
    const stageIndex = stages.indexOf(stage);
    const safeIndex = stageIndex < 0 ? 0 : stageIndex;
    const series = gender === 'female' ? 'female' : 'male';
    const isSideView = direction === 'left' || direction === 'right';
    const isElite = safeIndex >= 4;
    const row = isSideView && isElite ? safeIndex - 4 : safeIndex;
    const rowPosition = isSideView
        ? isElite ? row * 100 : (row / 3) * 100
        : (row / 5) * 100;
    const sheet = isSideView ? `walk-${isElite ? 'elite' : 'core'}` : `walk-${direction === 'up' ? 'back' : 'front'}`;
    const actionPose = actionPoses[motion];
    const isAction = !preview && actionPose !== undefined;
    const [previewLeft, previewTop, previewRight, previewBottom] = previewFrames[series][safeIndex];
    const previewWidth = previewRight - previewLeft;
    const previewHeight = previewBottom - previewTop;
    const previewAspectRatio = previewWidth / previewHeight;
    const previewPosition = `${(previewLeft / (1086 - previewWidth)) * 100}% ${(previewTop / (1448 - previewHeight)) * 100}%`;
    const previewBackgroundSize = `${(1086 / previewWidth) * 100}% ${(1448 / previewHeight) * 100}%`;

    return (
        <span aria-hidden="true" className={`relative inline-block shrink-0 ${fit ? 'size-full' : sizes[size]} ${className}`}>
            <span
                className={`absolute bg-no-repeat ${preview ? '' : isAction ? 'inset-0' : !isSideView || isElite ? 'inset-[8%]' : 'inset-x-[5%] top-[20%] bottom-[20%]'}`}
                style={{
                    backgroundImage: `url('/images/capybara-world/${isAction ? `capybara-actions-${series}-${stages[safeIndex]}.png` : preview ? 'capybara-progression-atlas.png' : `capybara-${series}-${sheet}.png`}')`,
                    width: preview ? `${Math.min(1, previewAspectRatio) * 100}%` : undefined,
                    height: preview ? `${Math.min(1, 1 / previewAspectRatio) * 100}%` : undefined,
                    left: preview ? previewAspectRatio < 1 ? '50%' : '0' : undefined,
                    top: preview ? previewAspectRatio > 1 ? '50%' : '0' : undefined,
                    backgroundSize: preview ? previewBackgroundSize : isAction ? '400% 100%' : isSideView ? isElite ? '400% 200%' : '400% 400%' : '400% 600%',
                    backgroundPosition: preview ? previewPosition : isAction && actionPose !== undefined
                        ? `${(actionPose / 3) * 100}% 0%`
                        : `0% ${rowPosition}%`,
                    transform: preview ? previewAspectRatio < 1 ? 'translateX(-50%)' : previewAspectRatio > 1 ? 'translateY(-50%)' : undefined : direction === 'left' ? 'scaleX(-1)' : undefined,
                    animation: !preview && motion === 'walk' ? 'capybaraSpriteWalk 960ms steps(4, end) infinite' : undefined,
                }}
            />
        </span>
    );
}
