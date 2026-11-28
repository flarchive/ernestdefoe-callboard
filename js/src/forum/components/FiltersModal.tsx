import Modal, { type IInternalModalAttrs } from 'flarum/common/components/Modal';
import Button from 'flarum/common/components/Button';
import { FilterControls, clearButton, type BoardFilters } from './Filters';
import { t } from '../util';

interface Attrs extends IInternalModalAttrs {
  filters: BoardFilters;
  set: (changes: Partial<BoardFilters>) => void;
}

/** On a phone, the board's selects live here instead of across the toolbar. */
export default class FiltersModal extends Modal<Attrs> {
  className() {
    return 'Modal--small CallboardFiltersModal';
  }

  title() {
    return t('filters.title');
  }

  content() {
    return (
      <div className="Modal-body">
        <div className="Form">
          <FilterControls filters={this.attrs.filters} set={this.attrs.set} stacked />
          <div className="CallboardFiltersModal-actions">
            {clearButton(this.attrs.set)}
            <Button className="Button Button--primary" onclick={() => this.hide()}>
              {t('filters.done')}
            </Button>
          </div>
        </div>
      </div>
    );
  }
}
