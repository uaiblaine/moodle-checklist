my $old = <<'OLD';
        $this->validate_links($linkcourseid, $linkurl, $groupingid);

        $newitem
OLD
chop $old;
my $new = <<'NEW';

        $newitem
NEW
chop $new;
s/\Q$old\E/$new/ or die "M05 did not match";
