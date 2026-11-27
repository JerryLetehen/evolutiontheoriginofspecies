import { PassOnlyState } from './PassOnlyState';

/** PHP state: Feeding. */
export class Feeding extends PassOnlyState {
    protected action(): string {
        return 'actPass';
    }

    protected label(): string {
        return _('Pass');
    }
}
