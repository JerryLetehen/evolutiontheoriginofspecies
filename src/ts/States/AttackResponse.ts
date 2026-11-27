import { PassOnlyState } from './PassOnlyState';

/** PHP state: AttackResponse. Stub: the defender can only decline. */
export class AttackResponse extends PassOnlyState {
    protected action(): string {
        return 'actDecline';
    }

    protected label(): string {
        return _('Use no defense');
    }
}
