my $old = <<'OLD';
        $this->itemchecks = [];

        $data->checklist
OLD
chop $old;
my $new = <<'NEW';
        $data->checklist
NEW
chop $new;
s/\Q$old\E/$new/ or die "B16 did not match";
