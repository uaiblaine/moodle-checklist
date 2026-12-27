my $old = <<'OLD';
            $DB->delete_records_select('checklist_item', 'checklist = ? AND userid <> 0', [$cm->instance]);

OLD
chop $old;
my $new = <<'NEW';

NEW
chop $new;
s/\Q$old\E/$new/ or die "Y12 did not match";
