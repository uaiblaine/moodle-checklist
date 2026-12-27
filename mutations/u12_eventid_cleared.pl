my $old = <<'OLD';
        $DB->set_field_select('checklist_item', 'eventid', 0, $select);

OLD
chop $old;
my $new = <<'NEW';

NEW
chop $new;
s/\Q$old\E/$new/ or die "U12 did not match";
