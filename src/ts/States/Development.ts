import { PassOnlyState } from './PassOnlyState';

/** PHP state: Development. */
export class Development extends PassOnlyState {
    protected action(): string {
        return 'actPass';
    }

    protected label(): string {
        return _('Pass');
    }
}
