my $old = <<'OLD';
'moduleid', 'hidden', 'groupingid',
OLD
chop $old;
my $new = <<'NEW';
'moduleid', 'hidden',
NEW
chop $new;
s/\Q$old\E/$new/ or die "B01 did not match";
my $old = <<'OLD';
        $item->annotate_ids('grouping', 'groupingid');

OLD
chop $old;
my $new = <<'NEW';

NEW
chop $new;
s/\Q$old\E/$new/ or die "B01 did not match";
