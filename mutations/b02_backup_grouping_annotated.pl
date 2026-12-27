my $old = <<'OLD';
        $item->annotate_ids('grouping', 'groupingid');

OLD
chop $old;
my $new = <<'NEW';

NEW
chop $new;
s/\Q$old\E/$new/ or die "B02 did not match";
